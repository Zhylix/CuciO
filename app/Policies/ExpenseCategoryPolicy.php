<?php

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;

class ExpenseCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function update(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }

    public function delete(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
