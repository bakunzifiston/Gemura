<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** orders.create = buy, orders.edit = fulfil as the seller. Either party sees the order. */
class OrderPolicy extends AccountResourcePolicy
{
    protected string $module = 'orders';

    protected function permissionsFor(string $action): array
    {
        return in_array($action, ['view', 'create', 'edit'], true) ? ["orders.{$action}", 'orders.manage'] : [];
    }

    public function browse(User $user): bool
    {
        return $this->viewAny($user) === true;
    }

    public function fulfil(User $user, Order $order): bool
    {
        return $this->hasAny($user, ['orders.edit', 'orders.manage']) && $order->seller_id === $this->context->accountId();
    }

    public function cancel(User $user, Order $order): bool
    {
        $active = $this->context->accountId();

        return ($order->account_id === $active && $this->hasAny($user, ['orders.create', 'orders.manage']))
            || ($order->seller_id === $active && $this->hasAny($user, ['orders.edit', 'orders.manage']));
    }
}
