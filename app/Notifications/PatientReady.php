<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/** To the doctor: the assistant has sent a patient in. */
class PatientReady extends Notification
{
    public function __construct(public Appointment $appointment)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $a = $this->appointment->loadMissing('patient');

        return [
            'kind'           => 'patient_ready',
            'appointment_id' => $a->id,
            'serial_no'      => $a->serial_no,
            'patient'        => $a->patient?->name,
            'patient_code'   => $a->patient?->patient_code,
            'visit_type'     => $a->visit_type,
            'url'            => route('prescriptions.create', ['appointment' => $a->id]),
        ];
    }
}
