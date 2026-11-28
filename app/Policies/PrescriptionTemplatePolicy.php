<?php

namespace App\Policies;

use App\Models\PrescriptionTemplate;
use App\Models\User;

class PrescriptionTemplatePolicy
{
    public function view(User $user, PrescriptionTemplate $t): bool
    {
        return $user->isAdmin() || $t->doctor_id === $user->id || $t->is_shared;
    }

    public function update(User $user, PrescriptionTemplate $t): bool
    {
        return $t->doctor_id === $user->id || $user->isAdmin();
    }

    public function delete(User $user, PrescriptionTemplate $t): bool
    {
        return $this->update($user, $t);
    }
}
