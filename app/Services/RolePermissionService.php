<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionService
{
    public const ROLES = [
        'owner',
        'manager',
        'cashier',
        'stock_keeper',
    ];

    public const PERMISSIONS = [
        // POS & Transactions
        'pos.access',
        'transactions.view',
        'transactions.create',
        'transactions.update',
        'transactions.delete',

        // Services & Master Data
        'services.view',
        'services.manage',
        'services.approve_price',
        'customers.manage',
        'washers.manage',
        'vehicle_types.manage',

        // Inventory & Suppliers
        'inventory.view',
        'inventory.manage',
        'suppliers.manage',

        // Finance & Reports
        'expenses.view',
        'expenses.manage',
        'reports.view',

        // Administration & Sync
        'users.manage',
        'activity_logs.view',
        'sheets.manage',
    ];

    public const ROLE_PERMISSIONS = [
        'owner' => self::PERMISSIONS,
        'manager' => [
            'pos.access',
            'transactions.view',
            'transactions.create',
            'transactions.update',
            'services.view',
            'services.manage',
            'customers.manage',
            'washers.manage',
            'vehicle_types.manage',
            'inventory.view',
            'inventory.manage',
            'suppliers.manage',
            'expenses.view',
            'expenses.manage',
            'reports.view',
            'activity_logs.view',
            'sheets.manage',
        ],
        'cashier' => [
            'pos.access',
            'transactions.view',
            'transactions.create',
            'transactions.update',
            'services.view',
            'customers.manage',
        ],
        'stock_keeper' => [
            'inventory.view',
            'inventory.manage',
            'suppliers.manage',
        ],
    ];

    public function ensureRolesExist(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }
    }
}
