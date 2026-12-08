<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use Auditable, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'mobile', 'password',
        'role', 'doctor_id', 'preferred_language', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active'         => 'boolean',
    ];

    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'doctor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }

    /** For an assistant: the doctor whose appointments they keep. */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /** For a doctor: their assistants. */
    public function assistants(): HasMany
    {
        return $this->hasMany(User::class, 'doctor_id')->where('role', 'assistant');
    }

    /** For a doctor: the clinics (chambers) they serve at (table clinic_doctor). */
    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_doctor', 'doctor_id', 'clinic_id')->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class, 'doctor_id')->orderBy('weekday')->orderBy('start_time');
    }

    /**
     * Doctors whose appointments this user may see and manage: an assistant
     * their own doctor, a doctor themself, the admin everyone.
     */
    public function managedDoctorIds(): ?array
    {
        return match ($this->role) {
            'admin'     => null, // all
            'doctor'    => [$this->id],
            default     => $this->doctor_id ? [$this->doctor_id] : [],
        };
    }
}
