<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['brand_name', 'generic_id', 'company_id', 'strength', 'dosage_form', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public const FORMS = [
        'Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Drop', 'Eye Drop', 'Ear Drop',
        'Nasal Spray', 'Inhaler', 'Cream', 'Ointment', 'Gel', 'Suppository', 'Powder', 'Sachet', 'Solution',
    ];

    /** Short prefix printed before the brand name, e.g. "Tab." */
    public const FORM_PREFIX = [
        'tablet' => 'Tab.', 'capsule' => 'Cap.', 'syrup' => 'Syr.', 'suspension' => 'Susp.',
        'injection' => 'Inj.', 'drop' => 'Drop', 'eye drop' => 'E/D', 'ear drop' => 'Ear/D',
        'nasal spray' => 'N/S', 'inhaler' => 'Inh.', 'cream' => 'Cr.', 'ointment' => 'Oint.',
        'gel' => 'Gel', 'suppository' => 'Supp.', 'powder' => 'Pwd.', 'sachet' => 'Sach.', 'solution' => 'Sol.',
    ];

    public function generic(): BelongsTo
    {
        return $this->belongsTo(Generic::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Brand starts with the term, or generic starts with it. */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $w->where('brand_name', 'like', $term . '%')
              ->orWhereHas('generic', fn (Builder $g) => $g->where('name', 'like', $term . '%'));
        });
    }

    public static function formPrefix(?string $form): string
    {
        return self::FORM_PREFIX[mb_strtolower(trim((string) $form))] ?? '';
    }

    public function getLabelAttribute(): string
    {
        return trim(self::formPrefix($this->dosage_form) . ' ' . $this->brand_name . ' ' . $this->strength);
    }

    /** Shape used by the autocomplete and templates. */
    public function toSuggestion(): array
    {
        return [
            'medicine_id'  => $this->id,
            'brand_name'   => $this->brand_name,
            'generic_id'   => $this->generic_id,
            'generic_name' => $this->generic?->name,
            'strength'     => $this->strength,
            'dosage_form'  => $this->dosage_form,
            'company'      => $this->company?->name,
            'label'        => $this->label,
        ];
    }
}
