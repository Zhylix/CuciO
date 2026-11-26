<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CarwashInitCommand extends Command
{
    protected $signature = 'carwash:init
                            {--name=Owner : Initial owner name}
                            {--email=owner@carwash.local : Initial owner email}
                            {--password=password : Initial owner password}
                            {--locale=id : Initial owner locale (en or id)}';

    protected $description = 'Initialize roles and create the initial Owner account if none exists';

    public function handle(RolePermissionService $roleService): int
    {
        $roleService->ensureRolesExist();
        $this->info('Roles verified: ' . implode(', ', RolePermissionService::ROLES));

        $existingOwner = User::role('owner')->first();
        if ($existingOwner) {
            $this->warn("Owner account already exists ({$existingOwner->email}). Skipping creation.");

            return self::SUCCESS;
        }

        $owner = User::create([
            'name' => (string) $this->option('name'),
            'email' => (string) $this->option('email'),
            'password' => Hash::make((string) $this->option('password')),
            'locale' => in_array($this->option('locale'), ['en', 'id'], true) ? $this->option('locale') : 'id',
            'is_active' => true,
        ]);

        $owner->assignRole('owner');
        $this->info("Initial Owner created: {$owner->email}");

        return self::SUCCESS;
    }
}
