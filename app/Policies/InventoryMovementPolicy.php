<?php

namespace App\Policies;

class InventoryMovementPolicy extends ChildResourcePolicy
{
    protected string $module = 'inventory';

    protected string $parent = 'product';

    protected function permissionsFor(string $action): array
    {
        return $action === 'view' ? ['view_inventory', 'manage_inventory'] : [];
    }
}
