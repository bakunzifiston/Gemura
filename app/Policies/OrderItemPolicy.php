<?php

namespace App\Policies;

class OrderItemPolicy extends ChildResourcePolicy
{
    protected string $module = 'orders';

    protected string $parent = 'order';

    protected function permissionsFor(string $action): array
    {
        return $action === 'view' ? ['orders.view', 'orders.manage'] : [];
    }
}
