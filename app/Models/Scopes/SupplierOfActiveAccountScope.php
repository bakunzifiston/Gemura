<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;

/**
 * Records about a supplier (payroll configuration) belong to the buyers of that supplier:
 * visible to an account that has (or had) a supplier relationship with it. Fails closed.
 */
class SupplierOfActiveAccountScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(ActiveAccountContext::class);

        if ($context->isUnscoped()) {
            return;
        }

        $active = $context->accountId();

        if ($active === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->whereIn($model->qualifyColumn('supplier_account_id'), DB::table('suppliers_customers')->where('customer_account_id', $active)->select('supplier_account_id'));
    }
}
