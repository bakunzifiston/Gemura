<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Personal data (notifications, bookmarks, points, rewards, referrals): only the signed-in user's own rows.
 * Fails closed without a user. Platform staff reach other users' rows only through explicit, audited services.
 */
class OwnedByUserScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (app(ActiveAccountContext::class)->isUnscoped()) {
            return;
        }

        $user = Auth::id();

        if ($user === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $columns = method_exists($model, 'userColumns') ? $model::userColumns() : ['user_id'];

        $builder->where(function (Builder $q) use ($columns, $model, $user) {
            foreach ($columns as $column) {
                $q->orWhere($model->qualifyColumn($column), $user);
            }
        });
    }
}
