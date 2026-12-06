<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Prescription extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'patient_id', 'doctor_id', 'hospital_id', 'clinic_id', 'appointment_id', 'visit_date', 'status', 'language',
        'complaints', 'diagnosis', 'copied_from_id',
    ];

    protected $casts = [
        'visit_date'   => 'date',
        'finalized_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // RX-14: Rx number such as RX-2026-000001 (counter restarts every year)
        static::creating(function (Prescription $rx) {
            $rx->rx_number ??= static::nextNumber();
            $rx->qr_token ??= Str::random(40);
        });
    }

    public static function nextNumber(): string
    {
        $year = (int) now()->year;
        $prefix = Setting::get('rx_number_prefix', 'RX');

        return $prefix . '-' . $year . '-' . str_pad((string) Sequence::next('rx', $year), 6, '0', STR_PAD_LEFT);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(PrescriptionMedicine::class)->orderBy('sort_order');
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(PrescriptionVital::class)->with('vital');
    }

    /** The first one is the main diagnosis. */
    public function diagnoses(): BelongsToMany
    {
        return $this->belongsToMany(Diagnosis::class, 'prescription_diagnoses')
            ->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }

    /** Investigations (tests) advised. */
    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(Test::class, 'prescription_investigations')
            ->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }

    public function advices(): BelongsToMany
    {
        return $this->belongsToMany(Advice::class, 'prescription_advices')
            ->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(PrescriptionFollowUp::class)->orderBy('sort_order')->orderBy('visit_date');
    }

    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'copied_from_id');
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** Vital value by code (bp, pulse, weight …), or null. */
    public function vital(string $code): ?string
    {
        return $this->vitals->first(fn ($v) => $v->vital?->code === $code)?->value;
    }

    public function bmi(): ?float
    {
        $w = (float) $this->vital('weight');
        $h = (float) $this->vital('height');
        if (! $w || ! $h) {
            return null;
        }
        $m = $h / 100;

        return round($w / ($m * $m), 1);
    }

    /** Diagnosis names (main first) and the free-text note, for lists and exports. */
    public function diagnosisText(?string $lang = null): string
    {
        return collect([$this->diagnoses->map->name($lang)->implode(', '), $this->diagnosis])->filter()->implode("\n");
    }

    /** The earliest follow-up date, for lists. */
    public function nextVisit(): ?\Illuminate\Support\Carbon
    {
        return $this->followUps->min('visit_date');
    }

    public function verifyUrl(): string
    {
        return route('verify', $this->qr_token);
    }

    /** RX-17: filters used by the prescription history screen. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, function (Builder $q, $term) {
                $q->where(function (Builder $w) use ($term) {
                    $w->where('rx_number', 'like', "%$term%")
                      ->orWhereHas('patient', fn (Builder $p) => $p->search($term));
                });
            })
            ->when($f['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($f['doctor_id'] ?? null, fn (Builder $q, $d) => $q->where('doctor_id', $d))
            ->when($f['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('visit_date', '>=', $d))
            ->when($f['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('visit_date', '<=', $d))
            ->when($f['diagnosis'] ?? null, fn (Builder $q, $d) => $q->where(fn (Builder $w) => $w
                ->where('diagnosis', 'like', "%$d%")
                ->orWhereHas('diagnoses', fn (Builder $x) => $x->where('name_en', 'like', "%$d%")->orWhere('name_bn', 'like', "%$d%")->orWhere('icd10', $d))))
            ->when($f['medicine'] ?? null, fn (Builder $q, $m) => $q->whereHas('medicines', fn (Builder $pm) => $pm
                ->where(fn (Builder $w) => $w->where('brand_name', 'like', "%$m%")->orWhere('generic_name', 'like', "%$m%"))));
    }
}
