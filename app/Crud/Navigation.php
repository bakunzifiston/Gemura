<?php

namespace App\Crud;

use App\Models\User;
use App\Support\AccountProfile;
use Illuminate\Support\Facades\Gate;

/**
 * Builds the sidebar from config/navigation.php. Items are only *shown* when the user is
 * allowed to use them; every route enforces authorization on its own regardless.
 */
class Navigation
{
    /** Icon per menu entry (names of resources/views/components/ui/icon.blade.php). */
    private const ICONS = [
        'nav.home' => 'home', 'nav.dashboard' => 'grid', 'nav.reports' => 'chart', 'nav.members' => 'users',
        'nav.farms' => 'farm', 'nav.animals' => 'paw', 'nav.animal_weights' => 'scale', 'nav.animal_health' => 'heart', 'nav.animal_breeding' => 'paw', 'nav.animal_calving' => 'paw',
        'nav.poultry' => 'egg', 'nav.flock_records' => 'clipboard', 'nav.flock_movements' => 'truck',
        'nav.pigs' => 'paw', 'nav.pig_weights' => 'scale', 'nav.pig_farrowings' => 'heart',
        'nav.milk_production' => 'drop', 'nav.supplier_relationships' => 'users', 'nav.milk_sales' => 'receipt', 'nav.rejection_reasons' => 'flag',
        'nav.gate_deliveries' => 'truck', 'nav.manifests' => 'file', 'nav.test_results' => 'clipboard', 'nav.credit_events' => 'coins', 'nav.supplier_transfers' => 'truck',
        'nav.staff_shifts' => 'clock', 'nav.cooling_tanks' => 'drop', 'nav.facility_status' => 'factory', 'nav.operational_profile' => 'cog',
        'nav.journal' => 'book', 'nav.trial_balance' => 'scale', 'nav.chart_of_accounts' => 'book', 'nav.payroll_runs' => 'cash', 'nav.payslips' => 'receipt', 'nav.charges' => 'tag',
        'nav.payroll_suppliers' => 'users', 'nav.loans' => 'coins', 'nav.wallets' => 'wallet',
        'nav.marketplace' => 'bag', 'nav.orders' => 'cart', 'nav.products' => 'box', 'nav.inventory_summary' => 'chart', 'nav.inventory_sales' => 'receipt',
        'nav.feed' => 'chat', 'nav.stories' => 'star', 'nav.bookmarks' => 'bookmark', 'nav.notifications' => 'bell', 'nav.rewards' => 'star',
        'nav.platform_dashboard' => 'grid', 'nav.platform_users' => 'users', 'nav.role_requests' => 'inbox', 'nav.platform_accounts' => 'building', 'nav.supervisors' => 'pin', 'nav.onboarding' => 'inbox',
        'nav.audit' => 'clock', 'nav.moderation' => 'flag', 'nav.categories' => 'tag', 'nav.inventory_items' => 'box', 'nav.inventory_categories' => 'tag',
        'nav.species' => 'paw', 'nav.breeds' => 'paw', 'nav.payroll_periods' => 'calendar', 'nav.platform_chart' => 'book',
    ];

    /** Groups that only make sense for an account that keeps a farm. */
    private const FARM_GROUPS = ['nav.groups.farm', 'nav.groups.poultry', 'nav.groups.pigs'];

    private const GROUP_ICONS = [
        'nav.groups.overview' => 'home', 'nav.groups.farm' => 'farm', 'nav.groups.poultry' => 'egg', 'nav.groups.pigs' => 'paw', 'nav.groups.dairy' => 'drop',
        'nav.groups.mcc' => 'factory', 'nav.groups.account' => 'chart', 'nav.groups.finance' => 'wallet', 'nav.groups.market' => 'bag', 'nav.groups.community' => 'chat', 'nav.groups.platform' => 'shield', 'nav.groups.reference' => 'tag',
    ];

    /**
     * @return list<array{label: string, items: list<array{label: string, url: string, active: bool}>}>
     */
    public function for(User $user): array
    {
        $groups = [];
        $hideFarm = app(AccountProfile::class)->hidesFarmScreens($user);

        foreach (config('navigation.groups') as $group) {
            $items = [];

            if ($hideFarm && in_array($group['label'], self::FARM_GROUPS, true)) {
                continue;
            }

            foreach ($group['items'] as $item) {
                if (! $this->allowed($item['can'] ?? null) || ($hideFarm && $item['label'] === 'nav.milk_production')) {
                    continue;
                }

                $items[] = [
                    'icon' => self::ICONS[$item['label']] ?? 'dot',
                    'label' => $item['label'],
                    'url' => route($item['route']),
                    'active' => request()->routeIs(($item['match'] ?? $item['route']).'*'),
                ];
            }

            if ($items !== []) {
                $groups[] = ['label' => $group['label'], 'icon' => self::GROUP_ICONS[$group['label']] ?? 'grid', 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * @param  array{0: string, 1?: string}|string|null  $rule
     */
    private function allowed(array|string|null $rule): bool
    {
        return match (true) {
            $rule === null => true,
            is_string($rule) => Gate::allows($rule),
            default => Gate::allows($rule[0], $rule[1] ?? null),
        };
    }
}
