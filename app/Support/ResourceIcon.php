<?php

namespace App\Support;

/** The icon shown in the first column of a resource's tables (names of components/ui/icon.blade.php). */
class ResourceIcon
{
    private const ICONS = [
        'farms' => 'farm', 'animals' => 'paw', 'animal-weights' => 'scale', 'animal-health' => 'heart', 'animal-breeding' => 'paw', 'animal-calving' => 'paw',
        'poultry' => 'egg', 'flock-records' => 'clipboard', 'flock-movements' => 'truck', 'pigs' => 'paw', 'pig-weights' => 'scale', 'pig-farrowings' => 'heart',
        'milk-production' => 'drop', 'supplier-relationships' => 'users', 'milk-sales' => 'receipt', 'gate-deliveries' => 'truck', 'manifests' => 'file', 'manifest-lines' => 'file',
        'test-results' => 'clipboard', 'credit-events' => 'coins', 'staff-shifts' => 'clock', 'operational-profile' => 'cog', 'cooling-tanks' => 'drop', 'facility-status' => 'factory',
        'journal' => 'book', 'chart-of-accounts' => 'book', 'loans' => 'coins', 'loan-repayments' => 'coins', 'wallets' => 'wallet',
        'inventory-categories' => 'tag', 'inventory-items' => 'box', 'payroll-periods' => 'calendar', 'payroll-suppliers' => 'users', 'charges' => 'tag', 'charge-suppliers' => 'users',
        'charge-applications' => 'receipt', 'payroll-runs' => 'cash', 'payslips' => 'receipt', 'payroll-deductions' => 'cash', 'rejection-reasons' => 'flag', 'species' => 'paw', 'breeds' => 'paw',
        'products' => 'box', 'inventory-movements' => 'truck', 'inventory-sales' => 'receipt', 'orders' => 'cart', 'order-items' => 'box', 'categories' => 'tag', 'supplier-transfers' => 'truck',
    ];

    public static function for(string $slug): string
    {
        return self::ICONS[$slug] ?? 'file';
    }
}
