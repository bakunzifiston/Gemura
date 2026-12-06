<?php

namespace App\Models\Concerns;

use App\Authorization\ActiveAccountContext;
use App\Models\Scopes\ActiveAccountScope;
use LogicException;

/**
 * Marks a model as owned by an account (column `account_id`) and isolates it.
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope(new ActiveAccountScope);

        static::creating(function ($model): void {
            $context = app(ActiveAccountContext::class);

            if ($context->isSupport()) {
                throw new LogicException('Support access is read-only.');
            }

            $active = $context->accountId();

            if ($active === null || $context->isUnscoped()) {
                return;
            }

            if ($model->account_id === null) {
                $model->account_id = $active;
            } elseif ($model->account_id !== $active) {
                throw new LogicException('Cannot create a record for an account other than the active one.');
            }
        });
    }
}
