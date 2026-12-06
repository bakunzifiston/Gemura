<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * For records shared by several accounts (a sale between supplier and customer, a delivery
 * between MCC and source): visible when the active account is ANY of the listed parties.
 * With no active account it matches nothing.
 */
class PartyAccountScope implements Scope
{
    /**
     * @param  list<string>  $columns
     */
    public function __construct(private readonly array $columns) {}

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

        $builder->where(function (Builder $q) use ($model, $accountId) {
            foreach ($this->columns as $column) {
                $q->orWhere($model->qualifyColumn($column), $accountId);
            }
        });
    }
}
