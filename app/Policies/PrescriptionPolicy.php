<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;

class PrescriptionPolicy
{
    /** Assistants only see final prescriptions (to print them). */
    public function view(User $user, Prescription $rx): bool
    {
        return $user->hasRole('admin', 'doctor') || $rx->isFinal();
    }

    public function create(User $user): bool
    {
        return $user->isDoctor();
    }

    /** Only the prescribing doctor edits, and only while it is a draft. */
    public function update(User $user, Prescription $rx): bool
    {
        return $rx->isDraft() && $user->id === $rx->doctor_id;
    }

    public function delete(User $user, Prescription $rx): bool
    {
        return $rx->isDraft() && ($user->id === $rx->doctor_id || $user->isAdmin());
    }
}
