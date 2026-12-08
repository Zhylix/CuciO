<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function create(array $data, User $actor): User
    {
        $role = $data['role'];

        if ($role === 'owner' && ! $actor->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        return DB::transaction(function () use ($data, $role): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'locale' => $data['locale'] ?? 'id',
                'phone' => $data['phone'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $user->syncRoles([$role]);

            return $user;
        });
    }

    public function update(User $target, array $data, User $actor): User
    {
        if ($target->isOwner() && ! $actor->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if (($data['role'] ?? null) === 'owner' && ! $actor->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        $nextIsActive = (bool) ($data['is_active'] ?? $target->is_active);
        $nextRole = ! empty($data['role']) ? (string) $data['role'] : null;

        if ($target->id === $actor->id) {
            if (! $nextIsActive || ($target->isOwner() && $nextRole !== null && $nextRole !== 'owner')) {
                throw new AuthorizationException(__('app.unauthorized'));
            }
        }

        $isRemovingOwnerPrivileges = $target->isOwner() && (! $nextIsActive || ($nextRole !== null && $nextRole !== 'owner'));
        if ($isRemovingOwnerPrivileges && ! $this->hasAnotherActiveOwner($target)) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        return DB::transaction(function () use ($target, $data, $nextIsActive): User {
            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'locale' => $data['locale'] ?? $target->locale,
                'phone' => $data['phone'] ?? null,
                'is_active' => $nextIsActive,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $target->update($payload);

            if (! empty($data['role'])) {
                $target->syncRoles([$data['role']]);
            }

            return $target->refresh();
        });
    }

    public function delete(User $target, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($target->isOwner() && ! $actor->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($target->isOwner() && ! $this->hasAnotherActiveOwner($target)) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        $target->delete();
    }

    private function hasAnotherActiveOwner(User $excluded): bool
    {
        return User::role('owner')
            ->where('is_active', true)
            ->where('id', '!=', $excluded->id)
            ->exists();
    }
}
