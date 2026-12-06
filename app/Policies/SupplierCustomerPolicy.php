<?php

namespace App\Policies;

/**
 * Uses the legacy supplier/customer permission codes of the production role catalogue.
 */
class SupplierCustomerPolicy extends AccountResourcePolicy
{
    protected string $module = 'suppliers';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_suppliers', 'view_customers'],
            'create' => ['create_suppliers', 'create_customers'],
            'edit' => ['update_suppliers', 'update_customers'],
            default => [],
        };
    }
}
