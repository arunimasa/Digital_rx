<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\Prescription;
use App\Models\User;
use App\Notifications\PatientReady;
use App\Notifications\PrescriptionReady;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The assistant's work: booking serials, fees, sending patients in and
 * closing visits. The doctor is told when a patient is ready; the assistant
 * is told when the prescription is finalised.
 */
class AppointmentService
{
    public function book(User $by, array $data): Appointment
    {
        $schedule = DoctorSchedule::forDate($data['doctor_id'], $data['appointment_date'], $data['clinic_id'] ?? null);

        if ($schedule?->max_patients) {
            $booked = Appointment::where('doctor_id', $data['doctor_id'])
                ->whereDate('appointment_date', $data['appointment_date'])
                ->where('status', '!=', 'cancelled')->count();
            if ($booked >= $schedule->max_patients) {
                throw ValidationException::withMessages([
                    'appointment_date' => __('All :n serials for this day are booked.', ['n' => $schedule->max_patients]),
                ]);
            }
        }

        $data['clinic_id'] ??= $schedule?->clinic_id;
        $data['visit_type'] ??= 'new';
        if (! isset($data['fee']) || $data['fee'] === '' || $data['fee'] === null) {
            $data['fee'] = $schedule?->feeFor($data['visit_type']) ?? 0;
        }
        $data['expected_time'] ??= $schedule?->start_time;
        $data['created_by'] = $by->id;
        $data['status'] = ! empty($data['arrived']) ? 'arrived' : 'booked';
        unset($data['arrived']);

        // Two assistants booking at the same moment: retry with the next serial
        for ($try = 0; ; $try++) {
            try {
                return DB::transaction(function () use ($data) {
                    $data['serial_no'] = Appointment::nextSerial($data['doctor_id'], $data['appointment_date']);

                    return Appointment::create($data);
                });
            } catch (QueryException $e) {
                if ($try >= 3) {
                    throw $e;
                }
            }
        }
    }

    /** Move an appointment along: arrived, ready (the doctor is told), done, cancelled. */
    public function setStatus(Appointment $a, string $status): Appointment
    {
        $changes = ['status' => $status];
        if ($status === 'ready') {
            $changes['ready_at'] = now();
        }
        if ($status === 'done') {
            $changes['done_at'] = now();
        }
        $a->update($changes);

        if ($status === 'ready') {
            $a->doctor->notify(new PatientReady($a));
        }

        return $a;
    }

    public function prescriptionFinalised(Prescription $rx): void
    {
        $a = $rx->appointment;
        if (! $a || in_array($a->status, ['done', 'cancelled'], true)) {
            return;
        }
        $a->update(['status' => 'seen']);

        $assistants = User::where('role', 'assistant')->where('doctor_id', $rx->doctor_id)->where('is_active', true)->get();
        foreach ($assistants as $assistant) {
            $assistant->notify(new PrescriptionReady($rx));
        }
    }
}
