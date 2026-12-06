<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionFollowUp extends Model
{
    protected $fillable = ['prescription_id', 'visit_date', 'note', 'sort_order'];

    protected $casts = ['visit_date' => 'date'];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }
}
