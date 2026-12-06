<?php

namespace App\Policies;

use App\Models\MilkSale;
use App\Models\User;

class MilkSalePolicy extends AccountResourcePolicy
{
    protected string $module = 'sales';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_sales'],
            'create' => ['create_sales'],
            'edit' => ['update_sales'],
            default => [],
        };
    }

    /** Status changes (accept, reject, cancel, mark deleted). Which ones are possible is decided by the service. */
    public function transition(User $user, MilkSale $sale): bool
    {
        return $this->allowed($user, 'edit') && $this->sameAccount($user, $sale);
    }

    /** Recording a payment. Only the customer side may pay; enforced again in the service. */
    public function pay(User $user, MilkSale $sale): bool
    {
        return $this->allowed($user, 'edit') && $this->sameAccount($user, $sale) && $sale->customer_account_id === $this->context->accountId();
    }
}
