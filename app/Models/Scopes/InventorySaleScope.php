<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;

/**
 * An inventory sale is visible to the seller (the account that owns the product) and to the buyer account.
 */
class InventorySaleScope implements Scope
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

        $builder->where(function (Builder $q) use ($model, $active) {
            $q->where($model->qualifyColumn('buyer_account_id'), $active)
                ->orWhereIn($model->qualifyColumn('product_id'), DB::table('products')->where('account_id', $active)->select('id'));
        });
    }
}
