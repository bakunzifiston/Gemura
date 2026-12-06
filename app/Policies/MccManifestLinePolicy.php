<?php

namespace App\Policies;

class MccManifestLinePolicy extends ChildResourcePolicy
{
    protected string $module = 'mcc';

    protected string $parent = 'manifest';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_collections', 'mcc_view_operations', 'mcc_view_own_operations'],
            'create' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            'edit' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            'delete' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            default => [],
        };
    }
}
