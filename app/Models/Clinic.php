<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    /** Doctors who serve at this clinic (table clinic_doctor). */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clinic_doctor', 'clinic_id', 'doctor_id')
            ->where('users.role', 'doctor')
            ->withTimestamps()
            ->orderBy('users.name');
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
