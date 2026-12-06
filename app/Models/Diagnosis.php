<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasBilingualName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Diagnosis extends Model
{
    use Auditable, HasBilingualName;

    protected $table = 'diagnoses';

    protected $fillable = ['name_en', 'name_bn', 'icd10', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function prescriptions(): BelongsToMany
    {
        return $this->belongsToMany(Prescription::class, 'prescription_diagnoses')->withPivot('sort_order');
    }

    public function toOption(): array
    {
        return ['id' => $this->id, 'name_en' => $this->name_en, 'name_bn' => $this->name_bn, 'icd10' => $this->icd10];
    }
}
