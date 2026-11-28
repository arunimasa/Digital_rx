<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateMedicine extends Model
{
    protected $fillable = ['template_id', 'medicine_id', 'dose', 'timing', 'duration', 'instruction', 'sort_order'];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }
}
