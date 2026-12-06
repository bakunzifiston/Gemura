<?php

namespace App\Policies;

class SupplierTransferPolicy extends AccountResourcePolicy
{
    protected string $module = 'mcc';

    protected function permissionsFor(string $action): array
    {
        return $action === 'view' ? ['mcc_view_operations', 'mcc_manage_operations'] : [];
    }
}
