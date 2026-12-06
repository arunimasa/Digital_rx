<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionMedicine extends Model
{
    protected $fillable = [
        'prescription_id', 'medicine_id', 'generic_id', 'brand_name', 'generic_name', 'strength', 'dosage_form',
        'dose', 'timing', 'duration', 'instruction', 'remarks', 'sort_order',
    ];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    public function getLabelAttribute(): string
    {
        return trim(Medicine::formPrefix($this->dosage_form) . ' ' . $this->brand_name . ' ' . $this->strength);
    }

    /** Row shape used by the prescription form (repeat Rx, edit). */
    public function toRow(): array
    {
        return [
            'medicine_id'  => $this->medicine_id,
            'brand_name'   => $this->brand_name,
            'generic_id'   => $this->generic_id,
            'generic_name' => $this->generic_name,
            'strength'     => $this->strength,
            'dosage_form'  => $this->dosage_form,
            'label'        => $this->label,
            'dose'         => $this->dose,
            'timing'       => $this->timing,
            'duration'     => $this->duration,
            'instruction'  => $this->instruction,
            'remarks'      => $this->remarks,
        ];
    }
}
