<?php

/*
|--------------------------------------------------------------------------
| Role -> permission grants for the Phase 2 permission codes (least privilege)
|--------------------------------------------------------------------------
| Applied by Database\Seeders\RolePermissionGrantSeeder. Only roles listed here
| receive anything; every other role (supplier, customer, collector, accountant,
| umucunda_a/b, casual_laborer, operator, regulator, leadership, regional_supervisor)
| receives NO farm, animal, poultry, pig or member permission.
|
| The seeder only ADDS missing grants to roles that already exist (matched by slug);
| it never removes or changes an existing grant.
|
| Derived from the role descriptions in the production catalogue; review before use.
| "manage" implies only view/create/edit/delete (see config/permissions.php), so
| export and members.assign_roles are listed explicitly where intended.
*/

$livestock = ['farms', 'animals', 'poultry', 'pigs', 'milk_production'];
$finance = ['accounting', 'payroll', 'loans', 'wallets'];
$trade = ['orders'];

return [
    'grants' => [
        // "Full platform access; all permissions" - used as the owner/administrator of a tenant account.
        'system_admin' => [
            ...array_map(fn ($m) => "{$m}.manage", $livestock),
            ...array_map(fn ($m) => "{$m}.export", $livestock),
            ...array_map(fn ($m) => "{$m}.manage", $finance),
            ...array_map(fn ($m) => "{$m}.manage", $trade),
            'accounting.reverse', 'accounting.export', 'payroll.approve', 'payroll.export', 'payroll.delete', 'loans.export', 'wallets.adjust',
            'members.manage', 'members.assign_roles',
        ],

        // "Administrative access; manage users and settings"
        'admin' => [
            ...array_map(fn ($m) => "{$m}.manage", $livestock),
            ...array_map(fn ($m) => "{$m}.manage", $finance),
            ...array_map(fn ($m) => "{$m}.manage", $trade),
            'members.manage', 'members.assign_roles',
        ],

        // "Full operational access ... can manage team members" - may manage members but NOT change roles.
        'manager' => [
            ...array_map(fn ($m) => "{$m}.manage", $livestock),
            ...array_map(fn ($m) => "{$m}.manage", $trade),
            'members.view', 'members.manage',
        ],

        // "Finance access only; dashboard, payroll, loans, charges and finance reporting"
        'accountant' => [
            ...array_map(fn ($m) => "{$m}.manage", $finance),
            'accounting.reverse', 'accounting.export', 'payroll.approve', 'payroll.export', 'payroll.delete', 'loans.export',
        ],

        // "Veterinary access" - sees farms, works on animal records, cannot create/delete animals.
        'veterinary_officer' => ['farms.view', 'animals.view', 'animals.edit'],
        'agent' => ['farms.view', 'animals.view', 'animals.edit'],

        // Suppliers and customers buy inputs from the marketplace.
        'supplier' => ['orders.view', 'orders.create'],
        'customer' => ['orders.view', 'orders.create'],

        // "Read-only access to main modules"
        'viewer' => ['farms.view', 'animals.view', 'poultry.view', 'pigs.view', 'milk_production.view', 'orders.view'],
    ],
];
