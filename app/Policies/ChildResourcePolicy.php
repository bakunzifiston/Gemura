<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;

/**
 * For records without their own account_id: the account is that of the parent record.
 */
abstract class ChildResourcePolicy extends AccountResourcePolicy
{
    /** Name of the BelongsTo relation to the account-owned parent. */
    protected string $parent;

    public function eagerRelations(): array
    {
        return [$this->parent];
    }

    protected function resourceAccountId(Model $resource): ?string
    {
        $resource->loadMissing($this->parent);

        return $resource->getRelation($this->parent)?->getAttribute('account_id');
    }

    protected function visibleToActive(Model $resource): bool
    {
        $resource->loadMissing($this->parent);
        $parent = $resource->getRelation($this->parent);

        if ($parent === null) {
            return false;
        }

        if (method_exists($parent, 'accountColumns')) {
            return in_array($this->context->accountId(), array_map(fn ($c) => $parent->getAttribute($c), $parent::accountColumns()), true);
        }

        return $parent->getAttribute('account_id') === $this->context->accountId();
    }
}
