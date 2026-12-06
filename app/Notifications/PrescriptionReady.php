<?php

namespace App\Notifications;

use App\Models\Prescription;
use Illuminate\Notifications\Notification;

/** To the assistant: the doctor finalised the prescription; print it and close the visit. */
class PrescriptionReady extends Notification
{
    public function __construct(public Prescription $rx)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $rx = $this->rx->loadMissing('patient', 'appointment');

        return [
            'kind'           => 'prescription_ready',
            'appointment_id' => $rx->appointment_id,
            'serial_no'      => $rx->appointment?->serial_no,
            'patient'        => $rx->patient?->name,
            'rx_number'      => $rx->rx_number,
            'url'            => route('prescriptions.print', $rx),
        ];
    }
}
