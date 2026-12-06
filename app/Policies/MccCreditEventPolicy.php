<?php

namespace App\Policies;

class MccCreditEventPolicy extends AccountResourcePolicy
{
    protected string $module = 'collections';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_collections', 'mcc_view_operations', 'mcc_view_own_operations'],
            'create' => [],
            'edit' => [],
            'delete' => [],
            default => [],
        };
    }
}
