<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Prescription extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'patient_id', 'doctor_id', 'visit_date', 'status', 'language',
        'complaints', 'bp_systolic', 'bp_diastolic', 'pulse', 'temperature', 'weight', 'height', 'spo2', 'resp_rate',
        'diagnosis', 'advice', 'next_visit_date', 'copied_from_id',
    ];

    protected $casts = [
        'visit_date'      => 'date',
        'next_visit_date' => 'date',
        'finalized_at'    => 'datetime',
        'temperature'     => 'float',
        'weight'          => 'float',
        'height'          => 'float',
    ];

    public const VITALS = ['bp_systolic', 'bp_diastolic', 'pulse', 'temperature', 'weight', 'height', 'spo2', 'resp_rate'];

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

    public function tests(): HasMany
    {
        return $this->hasMany(PrescriptionTest::class)->orderBy('sort_order');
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

    public function hasVitals(): bool
    {
        foreach (self::VITALS as $v) {
            if ($this->{$v} !== null) {
                return true;
            }
        }

        return false;
    }

    public function bmi(): ?float
    {
        if (! $this->weight || ! $this->height) {
            return null;
        }
        $m = $this->height / 100;

        return round($this->weight / ($m * $m), 1);
    }


    /** RX-20: public page opened by the QR code. */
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
            ->when($f['diagnosis'] ?? null, fn (Builder $q, $d) => $q->where('diagnosis', 'like', "%$d%"))
            ->when($f['medicine'] ?? null, fn (Builder $q, $m) => $q->whereHas('medicines', fn (Builder $pm) => $pm
                ->where(fn (Builder $w) => $w->where('brand_name', 'like', "%$m%")->orWhere('generic_name', 'like', "%$m%"))));
    }
}
