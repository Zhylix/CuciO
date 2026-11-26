<?php

namespace App\Policies;

use App\Models\ServicePrice;
use App\Models\User;

class ServicePricePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function update(User $user, ServicePrice $servicePrice): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function delete(User $user, ServicePrice $servicePrice): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
