<?php

namespace App\Policies;

use App\Models\InventorySale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Visible to the seller and to the buying account; only the seller sells and collects payments. */
class InventorySalePolicy extends AccountResourcePolicy
{
    protected string $module = 'inventory';

    protected function permissionsFor(string $action): array
    {
        return $action === 'view' ? ['view_inventory', 'manage_inventory'] : ($action === 'create' ? ['manage_inventory'] : []);
    }

    public function eagerRelations(): array
    {
        return ['product'];
    }

    protected function visibleToActive(Model $resource): bool
    {
        $resource->loadMissing('product');

        return in_array($this->context->accountId(), [$resource->getAttribute('buyer_account_id'), $resource->product?->account_id], true);
    }

    public function pay(User $user, InventorySale $sale): bool
    {
        $sale->loadMissing('product');

        return $this->hasAny($user, ['manage_inventory']) && $sale->product?->account_id === $this->context->accountId();
    }
}
