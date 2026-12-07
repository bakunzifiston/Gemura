<?php

namespace App\Policies;

use App\Models\User;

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

    /** Adding a supplier needs the supplier create code; adding a customer needs the customer create code. */
    public function register(User $user, string $direction): bool
    {
        return $this->hasAny($user, $direction === 'supplier' ? ['create_suppliers'] : ['create_customers']);
    }
}
