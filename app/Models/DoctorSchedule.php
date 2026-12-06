<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One weekly sitting of a doctor, with the visit fees for it. */
class DoctorSchedule extends Model
{
    use Auditable;

    protected $fillable = [
        'doctor_id', 'clinic_id', 'weekday', 'start_time', 'end_time', 'max_patients',
        'new_fee', 'follow_up_fee', 'report_fee', 'is_active',
    ];

    protected $casts = [
        'weekday'       => 'integer',
        'is_active'     => 'boolean',
        'new_fee'       => 'float',
        'follow_up_fee' => 'float',
        'report_fee'    => 'float',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function feeFor(string $visitType): float
    {
        return match ($visitType) {
            'follow_up' => $this->follow_up_fee,
            'report'    => $this->report_fee,
            default     => $this->new_fee,
        };
    }

    /** The sitting for this doctor on this date (and clinic, if given). */
    public static function forDate(int $doctorId, $date, ?int $clinicId = null): ?self
    {
        $weekday = \Illuminate\Support\Carbon::parse($date)->dayOfWeek;

        return static::where('doctor_id', $doctorId)->where('weekday', $weekday)->where('is_active', true)
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->orderBy('start_time')->first();
    }
}
