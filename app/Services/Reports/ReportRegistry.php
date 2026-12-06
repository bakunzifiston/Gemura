<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\Gate;

/**
 * The catalogue of reports and who may view/export each one. Export is always a separate, explicit permission.
 */
class ReportRegistry
{
    /**
     * @return array<string, array{view: list<string>, export: list<string>, params: list<string>}>
     */
    public function all(): array
    {
        return [
            'income-statement' => ['view' => ['accounting.view'], 'export' => ['accounting.export'], 'params' => ['from', 'to']],
            'balance-sheet' => ['view' => ['accounting.view'], 'export' => ['accounting.export'], 'params' => ['to']],
            'cash-movements' => ['view' => ['accounting.view'], 'export' => ['accounting.export'], 'params' => ['from', 'to', 'accounts']],
            'milk-production' => ['view' => ['milk_production.view'], 'export' => ['milk_production.export'], 'params' => ['from', 'to']],
            'milk-sales' => ['view' => ['view_sales'], 'export' => ['update_sales'], 'params' => ['from', 'to']],
            'payroll-summary' => ['view' => ['payroll.view'], 'export' => ['payroll.export'], 'params' => ['from', 'to']],
            'inventory-valuation' => ['view' => ['view_inventory', 'manage_inventory'], 'export' => ['manage_inventory'], 'params' => []],
            'orders-summary' => ['view' => ['orders.view', 'orders.manage'], 'export' => ['orders.manage'], 'params' => ['from', 'to']],
        ];
    }

    public function exists(string $slug): bool
    {
        return array_key_exists($slug, $this->all());
    }

    public function canView(string $slug): bool
    {
        return $this->any($this->all()[$slug]['view'] ?? []);
    }

    public function canExport(string $slug): bool
    {
        return $this->any($this->all()[$slug]['export'] ?? []);
    }

    /** @return list<string> */
    public function viewable(): array
    {
        return array_values(array_filter(array_keys($this->all()), fn ($s) => $this->canView($s)));
    }

    /** @param  list<string>  $codes */
    private function any(array $codes): bool
    {
        foreach ($codes as $code) {
            if (Gate::allows('account.can', $code)) {
                return true;
            }
        }

        return false;
    }
}
