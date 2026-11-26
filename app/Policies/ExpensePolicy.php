<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
