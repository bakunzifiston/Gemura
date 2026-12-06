<?php

namespace App\Models\Concerns;

use App\Authorization\ActiveAccountContext;
use App\Models\Scopes\PartyAccountScope;
use LogicException;

/**
 * Isolation for records with several account columns. A record may only be created when the
 * active account is one of its parties; the owner column (if any) defaults to the active account.
 */
trait BelongsToParties
{
    /** @return list<string> columns holding the parties' account ids */
    abstract public static function accountColumns(): array;

    /** Column filled with the active account when left empty on creation. */
    public static function ownerColumn(): ?string
    {
        return null;
    }

    public static function bootBelongsToParties(): void
    {
        static::addGlobalScope(new PartyAccountScope(static::accountColumns()));

        static::creating(function ($model): void {
            $context = app(ActiveAccountContext::class);

            if ($context->isSupport()) {
                throw new LogicException('Support access is read-only.');
            }

            $active = $context->accountId();

            if ($active === null || $context->isUnscoped()) {
                return;
            }

            if (($owner = static::ownerColumn()) && $model->getAttribute($owner) === null) {
                $model->setAttribute($owner, $active);
            }

            $parties = array_map(fn ($c) => $model->getAttribute($c), static::accountColumns());

            if (! in_array($active, $parties, true)) {
                throw new LogicException('Cannot create a record the active account is not a party of.');
            }
        });
    }
}
