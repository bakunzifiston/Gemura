<?php

namespace App\Policies;

class MccCoolingTankProfilePolicy extends AccountResourcePolicy
{
    protected string $module = 'mcc';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['mcc_view_operations', 'mcc_manage_operations'],
            'create' => ['mcc_manage_operations'],
            'edit' => ['mcc_manage_operations'],
            'delete' => ['mcc_manage_operations'],
            default => [],
        };
    }
}
