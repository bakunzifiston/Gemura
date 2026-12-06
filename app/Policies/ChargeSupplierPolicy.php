<?php

namespace App\Policies;

class ChargeSupplierPolicy extends ChildResourcePolicy
{
    protected string $module = 'payroll';

    protected string $parent = 'charge';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['payroll.view'],
            'create', 'edit', 'delete' => ['payroll.create'],
            default => [],
        };
    }
}
