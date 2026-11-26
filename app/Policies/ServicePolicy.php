<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'cashier']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function update(User $user, Service $service): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
