<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Appointment extends Model
{
    use Auditable;

    public const STATUSES = ['booked', 'arrived', 'ready', 'seen', 'done', 'cancelled'];
    public const VISIT_TYPES = ['new', 'follow_up', 'report'];

    protected $fillable = [
        'doctor_id', 'patient_id', 'clinic_id', 'appointment_date', 'serial_no', 'expected_time',
        'visit_type', 'fee', 'fee_paid', 'status', 'note', 'ready_at', 'done_at', 'created_by',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'fee'              => 'float',
        'fee_paid'         => 'boolean',
        'ready_at'         => 'datetime',
        'done_at'          => 'datetime',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class)->latestOfMany();
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNotIn('status', ['done', 'cancelled']);
    }

    /** Next serial number for the doctor on that day. */
    public static function nextSerial(int $doctorId, string $date): int
    {
        return (int) DB::table('appointments')->where('doctor_id', $doctorId)->whereDate('appointment_date', $date)->max('serial_no') + 1;
    }
}
