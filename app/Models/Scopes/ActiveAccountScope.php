<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts a model to the active account; with no active account it matches nothing.
 */
class ActiveAccountScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(ActiveAccountContext::class);

        if ($context->isUnscoped()) {
            return;
        }

        $accountId = $context->accountId();

        if ($accountId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('account_id'), $accountId);
    }
}
