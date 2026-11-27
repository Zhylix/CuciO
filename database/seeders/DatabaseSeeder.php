<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
            ExpenseCategorySeeder::class,
        ]);

        $owner = User::firstOrCreate(
            ['email' => 'owner@carwash.local'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
                'locale' => 'id',
                'is_active' => true,
            ]
        );

        $owner->syncRoles(['owner']);
    }
}
