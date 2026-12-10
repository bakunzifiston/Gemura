<?php

/*
|--------------------------------------------------------------------------
| Permission catalogue (see docs/architecture/ROLE_AND_PERMISSION_MODEL.md)
|--------------------------------------------------------------------------
| Rows of `platform_permissions` are the stored catalogue; this file declares
| what each code *means* to the application: its scope (platform vs account),
| legacy aliases and which modules support the standard actions.
*/

return [

    // Standard action names.
    'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export', 'manage'],

    // "<module>.manage" implies ONLY these ordinary actions. Sensitive actions (approve,
    // export, assign_roles, ...) are never implied and must be granted explicitly.
    'manage_implies' => ['view', 'create', 'edit', 'delete'],

    // Modules where "manage" implies even less. Financial history must never be deleted
    // through a blanket "manage" grant. (Declared ahead of the finance modules.)
    'manage_implies_overrides' => [
        'accounting' => ['view', 'create', 'edit'],
        'payroll' => ['view', 'create', 'edit'],
        'loans' => ['view', 'create', 'edit'],
        'wallets' => ['view', 'create', 'edit'],
    ],

    // Account-scope modules introduced by the authorization layer (Phase 2).
    'account_modules' => [
        'farms' => ['view', 'create', 'edit', 'delete', 'export', 'manage'],
        'animals' => ['view', 'create', 'edit', 'delete', 'export', 'manage'],
        'poultry' => ['view', 'create', 'edit', 'delete', 'export', 'manage'],
        'pigs' => ['view', 'create', 'edit', 'delete', 'export', 'manage'],
        'milk_production' => ['view', 'create', 'edit', 'delete', 'export', 'manage'],
        // Finance. "reverse", "approve", "export" and "adjust" are sensitive and never implied by "manage".
        'accounting' => ['view', 'create', 'reverse', 'export', 'manage'],
        'payroll' => ['view', 'create', 'edit', 'delete', 'approve', 'export', 'manage'],
        'loans' => ['view', 'create', 'edit', 'export', 'manage'],
        'wallets' => ['view', 'create', 'edit', 'adjust', 'manage'],
        // Marketplace orders: "create" = buy, "edit" = fulfil as the seller.
        'orders' => ['view', 'create', 'edit', 'manage'],
        // assign_roles is deliberately separate from manage: changing roles is a sensitive action.
        'members' => ['view', 'create', 'edit', 'delete', 'manage', 'assign_roles'],
    ],

    // Platform-scope codes. Only honoured for a role held in an account of type "admin".
    'platform_codes' => [
        'platform.users.view',
        'platform.users.manage',
        'platform.accounts.view',
        'platform.accounts.manage',
        'platform.roles.manage',
        'platform.audit.view',
        'platform.account_data.view',
        // Aggregated, non-identifying business figures over all accounts (litres, rejection rate, milk value, loans) on the platform dashboard.
        'platform.analytics.view',
        // Species and breeds are global reference data shared by every account.
        'platform.reference_data.manage',
        // The shared chart of accounts and the payroll calendar.
        'platform.chart_of_accounts.manage',
        // Hide/remove community content and award points, rewards and referrals.
        'platform.community.moderate',
        // Review MCC onboarding submissions (contain personal data).
        'platform.onboarding.review',
        // Turn the global payroll payment switch on or off (audited). Nobody else, including account administrators, can.
        'platform.payroll.switch',
    ],

    // Legacy catalogue codes that map onto canonical ones. All other legacy
    // codes (view_inventory, mcc_*, dashboard.view, ...) are used verbatim.
    'aliases' => [
        'manage_users' => 'members.manage',
        'view_users' => 'members.view',
    ],

    // Platform support sessions: explicit, written reason, read-only, time-limited (not renewable).
    'support' => [
        'default_minutes' => 30,
        'min_minutes' => 5,
        'max_minutes' => 60,
    ],
];
