<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Encounter;
use App\Models\User;

class EncounterPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Reception, Role::Doctor, Role::Nurse, Role::Finance], true);
    }

    public function view(User $user, Encounter $encounter): bool
    {
        return match ($user->role) {
            Role::Reception, Role::Finance => true,
            Role::Doctor => $user->id === $encounter->doctor_id,
            Role::Nurse => $user->ward_id === $encounter->ward_id,
            default => false,
        };
    }

    public function viewChart(User $user, Encounter $encounter): bool
    {
        return in_array($user->role, [Role::Doctor, Role::Nurse], true) && $this->view($user, $encounter);
    }

    public function writeChart(User $user, Encounter $encounter): bool
    {
        return $user->role === Role::Doctor && $this->view($user, $encounter);
    }

    public function nurse(User $user, Encounter $encounter): bool
    {
        return $user->role === Role::Nurse && $this->view($user, $encounter);
    }

    public function invoice(User $user, Encounter $encounter): bool
    {
        return $user->role === Role::Finance;
    }
}
