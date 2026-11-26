<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'stock_keeper']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'stock_keeper']);
    }

    public function update(User $user, InventoryItem $item): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'stock_keeper']);
    }

    public function delete(User $user, InventoryItem $item): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
