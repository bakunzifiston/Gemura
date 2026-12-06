<?php

namespace App\Models\Scopes;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;

/**
 * A payslip is visible to the paying account (through its run) and to the supplier it is for.
 */
class PayslipScope implements Scope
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
            $q->where($model->qualifyColumn('supplier_account_id'), $active)
                ->orWhereIn($model->qualifyColumn('run_id'), DB::table('payroll_runs')->where('account_id', $active)->select('id'));
        });
    }
}
