<?php

namespace App\Policies;

use App\Models\DeliveryOrder;
use App\Models\User;

class DeliveryOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['finance-admin', 'it-admin']);
    }

    public function view(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return in_array($user->role, ['finance-admin', 'it-admin']);
    }
}