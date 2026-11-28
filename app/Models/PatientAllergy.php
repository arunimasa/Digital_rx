<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAllergy extends Model
{
    protected $fillable = ['patient_id', 'generic_id', 'allergen_name', 'reaction_note'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function generic(): BelongsTo
    {
        return $this->belongsTo(Generic::class);
    }
}
