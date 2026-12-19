<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\MedicalOrder;
use App\Models\User;

class MedicalOrderPolicy
{
    public function viewQueueItem(User $user, MedicalOrder $order): bool
    {
        return $user->role->queue() === $order->type;
    }

    public function publish(User $user, MedicalOrder $order): bool
    {
        return $user->role === Role::Lab && $user->can_publish_lab && $order->type === ServiceType::Lab;
    }
}
