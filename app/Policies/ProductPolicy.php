<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy extends AccountResourcePolicy
{
    protected string $module = 'inventory';

    protected function permissionsFor(string $action): array
    {
        return $action === 'view' ? ['view_inventory', 'manage_inventory'] : ['manage_inventory'];
    }

    /** Stock corrections, images and categories belong to whoever may edit the product. */
    public function adjust(User $user, Product $product): bool
    {
        return $this->update($user, $product) === true;
    }
}
