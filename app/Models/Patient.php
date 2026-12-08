<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['patient_code', 'name', 'age', 'age_unit', 'sex', 'mobile', 'address', 'created_by'];

    protected static function booted(): void
    {
        // RX-05: automatic patient ID, e.g. P-000123
        static::creating(function (Patient $p) {
            if (! $p->patient_code) {
                $p->patient_code = static::nextCode();
            }
        });
    }

    public static function nextCode(): string
    {
        $prefix = Setting::get('patient_code_prefix', 'P');

        return $prefix . '-' . str_pad((string) Sequence::next('patient'), 6, '0', STR_PAD_LEFT);
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** Today's appointment while the patient is in the room with the doctor (sent in, not yet prescribed). */
    public function currentVisit(): HasOne
    {
        return $this->hasOne(Appointment::class)
            ->where('status', 'ready')
            ->whereDate('appointment_date', today())
            ->latest('ready_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * RX-06: search by patient ID, name or mobile.
     * "123" also finds P-000123, and mobile matches ignore a leading +88.
     */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $w->where('patient_code', $term)
              ->orWhere('name', 'like', '%' . $term . '%');

            $digits = preg_replace('/\D/', '', $term);
            if ($digits !== '') {
                if (strlen($digits) <= 6) {
                    $w->orWhere('patient_code', 'like', '%-' . str_pad($digits, 6, '0', STR_PAD_LEFT));
                }
                if (strlen($digits) >= 4) {
                    $w->orWhere('mobile', 'like', '%' . preg_replace('/^(\+?88)/', '', $digits) . '%');
                }
            }
        });
    }

    public function ageLabel(string $lang = 'en'): string
    {
        if ($this->age === null) {
            return '';
        }

        $units = [
            'en' => ['years' => 'Y', 'months' => 'M', 'days' => 'D'],
            'bn' => ['years' => 'বছর', 'months' => 'মাস', 'days' => 'দিন'],
        ];

        $num = $lang === 'bn' ? \App\Support\Fmt::bnDigits((string) $this->age) : $this->age;

        return $num . ' ' . ($units[$lang][$this->age_unit] ?? $this->age_unit);
    }

    public function sexLabel(string $lang = 'en'): string
    {
        $labels = [
            'en' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
            'bn' => ['male' => 'পুরুষ', 'female' => 'মহিলা', 'other' => 'অন্যান্য'],
        ];

        return $labels[$lang][$this->sex] ?? $this->sex;
    }

    /** Allergy names as one comma separated string. */
    public function getAllergyListAttribute(): string
    {
        return $this->allergies->pluck('allergen_name')->implode(', ');
    }

    /** Replace the patient's allergies from free text (comma or new line separated). */
    public function syncAllergies(?string $text): void
    {
        $names = collect(preg_split('/[,\n;]+/', (string) $text))
            ->map(fn ($n) => trim(preg_replace('/\s+/', ' ', $n)))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->values();

        $this->allergies()->delete();

        foreach ($names as $name) {
            $generic = Generic::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
            $this->allergies()->create(['allergen_name' => $name, 'generic_id' => $generic?->id]);
        }
    }
}
