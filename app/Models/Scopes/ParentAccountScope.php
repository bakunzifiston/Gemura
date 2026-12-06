<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * For tables without account_id: only rows whose (account-scoped) parent is visible.
 */
class ParentAccountScope implements Scope
{
    public function __construct(private readonly string $relation) {}

    public function apply(Builder $builder, Model $model): void
    {
        if (app(ActiveAccountContext::class)->isUnscoped()) {
            return;
        }

        $builder->whereHas($this->relation);
    }
}
