<?php

namespace App\Models\Concerns;

use App\Models\Scopes\ParentAccountScope;

/**
 * For tables that have no account_id of their own: isolation is inherited from
 * the parent relation named by accountParentRelation().
 */
trait ScopedThroughParent
{
    abstract public static function accountParentRelation(): string;

    public static function bootScopedThroughParent(): void
    {
        static::addGlobalScope(new ParentAccountScope(static::accountParentRelation()));
    }
}
