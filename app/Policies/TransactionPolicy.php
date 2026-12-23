<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'cashier']);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'cashier']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'manager', 'cashier']);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        if ($user->hasAnyRole(['owner', 'manager'])) {
            return true;
        }

        if ($user->hasRole('cashier')) {
            return $transaction->transaction_at?->timezone('Asia/Jakarta')->isToday() ?? false;
        }

        return false;
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        if ($user->hasAnyRole(['owner', 'manager'])) {
            return true;
        }

        if ($user->hasRole('cashier')) {
            return $transaction->payment_status === 'unpaid'
                && in_array($transaction->wash_status, ['waiting', 'washing', 'ready'], true)
                && ($transaction->transaction_at?->timezone('Asia/Jakarta')->isToday() ?? false);
        }

        return false;
    }

    public function edit(User $user, Transaction $transaction): bool
    {
        return $user->hasAnyRole(['owner', 'manager'])
            && $transaction->voided_at === null
            && ! $transaction->trashed();
    }

    public function completeUnpaid(User $user, Transaction $transaction): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
