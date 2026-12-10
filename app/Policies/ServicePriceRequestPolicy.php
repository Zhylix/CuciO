<?php

namespace App\Policies;

use App\Models\ServicePriceRequest;
use App\Models\User;

class ServicePriceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function review(User $user, ServicePriceRequest $request): bool
    {
        return $user->isOwner() && (int) $request->requested_by !== (int) $user->id;
    }
}
