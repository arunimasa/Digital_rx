<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A chamber / outpatient room, usually inside a hospital. */
class Clinic extends Model
{
    use Auditable;

    protected $fillable = ['hospital_id', 'name', 'address', 'phone', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** "Popular Diagnostic, Room 305" */
    public function getFullNameAttribute(): string
    {
        return $this->hospital ? $this->hospital->name . ', ' . $this->name : $this->name;
    }
}
