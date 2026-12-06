<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionVital extends Model
{
    protected $fillable = ['prescription_id', 'vital_id', 'value'];

    public function vital(): BelongsTo
    {
        return $this->belongsTo(Vital::class);
    }
}
