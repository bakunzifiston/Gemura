<?php

use App\Models\AccountingTransaction;
use App\Models\Animal;
use App\Models\AnimalBreeding;
use App\Models\AnimalCalving;
use App\Models\AnimalHealth;
use App\Models\AnimalWeight;
use App\Models\Charge;
use App\Models\Farm;
use App\Models\FlockDailyRecord;
use App\Models\FlockMovement;
use App\Models\InventorySale;
use App\Models\Loan;
use App\Models\MccCoolingTankProfile;
use App\Models\MccCreditEvent;
use App\Models\MccFacilitySnapshot;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\MccOperationalProfile;
use App\Models\MccStaffShift;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Models\Order;
use App\Models\PayrollPayslip;
use App\Models\PayrollRun;
use App\Models\PayrollSupplier;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Models\PigFarrowing;
use App\Models\PoultryFlock;
use App\Models\Product;
use App\Models\SupplierCustomer;
use App\Models\SupplierTransfer;
use App\Models\Wallet;

return [
    'groups' => [
        [
            'label' => 'nav.groups.overview',
            'items' => [
                ['label' => 'nav.home', 'route' => 'home'],
            ],
        ],
        [
            'label' => 'nav.groups.farm',
            'items' => [
                ['label' => 'nav.farms', 'route' => 'farms.index', 'match' => 'farms.', 'can' => ['viewAny', Farm::class]],
                ['label' => 'nav.animals', 'route' => 'animals.index', 'match' => 'animals.', 'can' => ['viewAny', Animal::class]],
                ['label' => 'nav.animal_weights', 'route' => 'animal-weights.index', 'match' => 'animal-weights.', 'can' => ['viewAny', AnimalWeight::class]],
                ['label' => 'nav.animal_health', 'route' => 'animal-health.index', 'match' => 'animal-health.', 'can' => ['viewAny', AnimalHealth::class]],
                ['label' => 'nav.animal_breeding', 'route' => 'animal-breeding.index', 'match' => 'animal-breeding.', 'can' => ['viewAny', AnimalBreeding::class]],
                ['label' => 'nav.animal_calving', 'route' => 'animal-calving.index', 'match' => 'animal-calving.', 'can' => ['viewAny', AnimalCalving::class]],
            ],
        ],
        [
            'label' => 'nav.groups.poultry',
            'items' => [
                ['label' => 'nav.poultry', 'route' => 'poultry.index', 'match' => 'poultry.', 'can' => ['viewAny', PoultryFlock::class]],
                ['label' => 'nav.flock_records', 'route' => 'flock-records.index', 'match' => 'flock-records.', 'can' => ['viewAny', FlockDailyRecord::class]],
                ['label' => 'nav.flock_movements', 'route' => 'flock-movements.index', 'match' => 'flock-movements.', 'can' => ['viewAny', FlockMovement::class]],
            ],
        ],
        [
            'label' => 'nav.groups.pigs',
            'items' => [
                ['label' => 'nav.pigs', 'route' => 'pigs.index', 'match' => 'pigs.', 'can' => ['viewAny', PigBatch::class]],
                ['label' => 'nav.pig_weights', 'route' => 'pig-weights.index', 'match' => 'pig-weights.', 'can' => ['viewAny', PigBatchWeight::class]],
                ['label' => 'nav.pig_farrowings', 'route' => 'pig-farrowings.index', 'match' => 'pig-farrowings.', 'can' => ['viewAny', PigFarrowing::class]],
            ],
        ],
        [
            'label' => 'nav.groups.dairy',
            'items' => [
                ['label' => 'nav.milk_production', 'route' => 'milk-production.index', 'match' => 'milk-production.', 'can' => ['viewAny', MilkProduction::class]],
                ['label' => 'nav.supplier_relationships', 'route' => 'supplier-relationships.index', 'match' => 'supplier-relationships.', 'can' => ['viewAny', SupplierCustomer::class]],
                ['label' => 'nav.milk_sales', 'route' => 'milk-sales.index', 'match' => 'milk-sales.', 'can' => ['viewAny', MilkSale::class], 'unless_query' => ['direction', 'bought']],
                // For a collection centre, what it buys from its suppliers is its COLLECTION: the "bought" tab of the sales page.
                ['label' => 'nav.milk_collection', 'route' => 'milk-sales.index', 'params' => ['direction' => 'bought'], 'match' => 'milk-sales.', 'query' => ['direction', 'bought'], 'can' => ['viewAny', MilkSale::class], 'only' => 'collection_centre'],
            ],
        ],
        [
            'label' => 'nav.groups.mcc',
            'items' => [
                ['label' => 'nav.gate_deliveries', 'route' => 'gate-deliveries.index', 'match' => 'gate-deliveries.', 'can' => ['viewAny', MccGateDelivery::class]],
                ['label' => 'nav.manifests', 'route' => 'manifests.index', 'match' => 'manifests.', 'can' => ['viewAny', MccMilkManifest::class]],
                ['label' => 'nav.test_results', 'route' => 'test-results.index', 'match' => 'test-results.', 'can' => ['viewAny', MccMilkTestResult::class]],
                ['label' => 'nav.credit_events', 'route' => 'credit-events.index', 'match' => 'credit-events.', 'can' => ['viewAny', MccCreditEvent::class]],
                ['label' => 'nav.supplier_transfers', 'route' => 'supplier-transfers.index', 'match' => 'supplier-transfers.', 'can' => ['viewAny', SupplierTransfer::class]],
                ['label' => 'nav.staff_shifts', 'route' => 'staff-shifts.index', 'match' => 'staff-shifts.', 'can' => ['viewAny', MccStaffShift::class]],
                ['label' => 'nav.cooling_tanks', 'route' => 'cooling-tanks.index', 'match' => 'cooling-tanks.', 'can' => ['viewAny', MccCoolingTankProfile::class]],
                ['label' => 'nav.facility_status', 'route' => 'facility-status.index', 'match' => 'facility-status.', 'can' => ['viewAny', MccFacilitySnapshot::class]],
                ['label' => 'nav.operational_profile', 'route' => 'operational-profile.index', 'match' => 'operational-profile.', 'can' => ['viewAny', MccOperationalProfile::class]],
            ],
        ],
        [
            'label' => 'nav.groups.account',
            'items' => [
                ['label' => 'nav.reports', 'route' => 'reports.index', 'match' => 'reports.', 'can' => ['account.can', 'accounting.view']],
                ['label' => 'nav.members', 'route' => 'members.index', 'match' => 'members.', 'can' => ['account.can', 'members.view']],
            ],
        ],
        [
            'label' => 'nav.groups.finance',
            'items' => [
                ['label' => 'nav.journal', 'route' => 'journal.index', 'match' => 'journal.', 'can' => ['viewAny', AccountingTransaction::class]],
                ['label' => 'nav.trial_balance', 'route' => 'ledger.trial-balance', 'match' => 'ledger.', 'can' => ['account.can', 'accounting.view']],
                ['label' => 'nav.chart_of_accounts', 'route' => 'chart-of-accounts.index', 'match' => 'chart-of-accounts.', 'can' => ['account.can', 'accounting.view']],
                ['label' => 'nav.payroll_runs', 'route' => 'payroll-runs.index', 'match' => 'payroll-runs.', 'can' => ['viewAny', PayrollRun::class]],
                ['label' => 'nav.payslips', 'route' => 'payslips.index', 'match' => 'payslips.', 'can' => ['viewAny', PayrollPayslip::class]],
                ['label' => 'nav.charges', 'route' => 'charges.index', 'match' => 'charges.', 'can' => ['viewAny', Charge::class]],
                ['label' => 'nav.payroll_suppliers', 'route' => 'payroll-suppliers.index', 'match' => 'payroll-suppliers.', 'can' => ['viewAny', PayrollSupplier::class]],
                ['label' => 'nav.loans', 'route' => 'loans.index', 'match' => 'loans.', 'can' => ['viewAny', Loan::class]],
                ['label' => 'nav.wallets', 'route' => 'wallets.index', 'match' => 'wallets.', 'can' => ['viewAny', Wallet::class]],
            ],
        ],
        [
            'label' => 'nav.groups.market',
            'items' => [
                ['label' => 'nav.marketplace', 'route' => 'marketplace.index', 'match' => 'marketplace.', 'can' => ['browse', Order::class]],
                ['label' => 'nav.orders', 'route' => 'orders.index', 'match' => 'orders.', 'can' => ['viewAny', Order::class]],
                ['label' => 'nav.products', 'route' => 'products.index', 'match' => 'products.', 'can' => ['viewAny', Product::class]],
                ['label' => 'nav.inventory_summary', 'route' => 'inventory.summary', 'match' => 'inventory.', 'can' => ['viewAny', Product::class]],
                ['label' => 'nav.inventory_sales', 'route' => 'inventory-sales.index', 'match' => 'inventory-sales.', 'can' => ['viewAny', InventorySale::class]],
            ],
        ],
        [
            'label' => 'nav.groups.directory',
            'items' => [
                ['label' => 'nav.directory_mccs', 'route' => 'platform.accounts.index', 'params' => ['directory' => 'mcc'], 'match' => 'platform.accounts.', 'query' => ['directory', 'mcc'], 'can' => 'platform.accounts.view'],
                ['label' => 'nav.directory_inactive_mccs', 'route' => 'platform.accounts.index', 'params' => ['directory' => 'mcc_inactive'], 'match' => 'platform.accounts.', 'query' => ['directory', 'mcc_inactive'], 'can' => 'platform.accounts.view'],
            ],
        ],
        [
            'label' => 'nav.groups.platform',
            'items' => [
                ['label' => 'nav.platform_dashboard', 'route' => 'platform.dashboard', 'match' => 'platform.dashboard', 'can' => 'platform.accounts.view'],
                ['label' => 'nav.platform_users', 'route' => 'platform.users.index', 'match' => 'platform.users.', 'can' => 'platform.users.view'],
                ['label' => 'nav.payroll_switch', 'route' => 'platform.payroll-switch.show', 'match' => 'platform.payroll-switch.', 'can' => 'platform.payroll.switch'],
                ['label' => 'nav.role_requests', 'route' => 'platform.role-requests.index', 'match' => 'platform.role-requests.', 'can' => 'platform.users.manage'],
                ['label' => 'nav.platform_accounts', 'route' => 'platform.accounts.index', 'match' => 'platform.accounts.', 'can' => 'platform.accounts.view', 'unless_param' => 'directory'],
                ['label' => 'nav.supervisors', 'route' => 'platform.supervisors.index', 'match' => 'platform.supervisors.', 'can' => 'platform.accounts.view'],
                ['label' => 'nav.data_health', 'route' => 'platform.data-health', 'can' => 'platform.accounts.view'],
                ['label' => 'nav.onboarding', 'route' => 'platform.onboarding.index', 'match' => 'platform.onboarding.', 'can' => 'platform.onboarding.review'],
                ['label' => 'nav.audit', 'route' => 'platform.audit.index', 'match' => 'platform.audit.', 'can' => 'platform.audit.view'],
                ['label' => 'nav.moderation', 'route' => 'platform.community.index', 'match' => 'platform.community.', 'can' => 'platform.community.moderate'],
            ],
        ],
        [
            'label' => 'nav.groups.reference',
            'items' => [
                ['label' => 'nav.species', 'route' => 'platform.species.index', 'match' => 'platform.species.', 'can' => 'platform.reference_data.manage'],
                ['label' => 'nav.inventory_categories', 'route' => 'platform.inventory-categories.index', 'match' => 'platform.inventory-categories.', 'can' => 'platform.reference_data.manage'],
                ['label' => 'nav.categories', 'route' => 'platform.categories.index', 'match' => 'platform.categories.', 'can' => 'platform.reference_data.manage'],
                ['label' => 'nav.inventory_items', 'route' => 'platform.inventory-items.index', 'match' => 'platform.inventory-items.', 'can' => 'platform.reference_data.manage'],
                ['label' => 'nav.payroll_periods', 'route' => 'platform.payroll-periods.index', 'match' => 'platform.payroll-periods.', 'can' => 'platform.chart_of_accounts.manage'],
                ['label' => 'nav.platform_chart', 'route' => 'platform.chart-of-accounts.index', 'match' => 'platform.chart-of-accounts.', 'can' => 'platform.chart_of_accounts.manage'],
                ['label' => 'nav.rejection_reasons', 'route' => 'platform.rejection-reasons.index', 'match' => 'platform.rejection-reasons.', 'can' => 'platform.reference_data.manage'],
                ['label' => 'nav.breeds', 'route' => 'platform.breeds.index', 'match' => 'platform.breeds.', 'can' => 'platform.reference_data.manage'],
            ],
        ],
        [
            'label' => 'nav.groups.community',
            'items' => [
                ['label' => 'nav.feed', 'route' => 'feed.index', 'match' => 'feed.'],
                ['label' => 'nav.stories', 'route' => 'stories.index', 'match' => 'stories.'],
                ['label' => 'nav.bookmarks', 'route' => 'bookmarks.index', 'match' => 'bookmarks.'],
                ['label' => 'nav.notifications', 'route' => 'notifications.index', 'match' => 'notifications.'],
                ['label' => 'nav.rewards', 'route' => 'rewards.index', 'match' => 'rewards.'],
            ],
        ],
    ],
];
