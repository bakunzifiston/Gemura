<?php

namespace App\Services\Finance;

use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The shared chart of accounts. Posted history depends on it, so codes and types are protected
 * once used and accounts that were used are deactivated, never deleted.
 */
class ChartOfAccountService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $parentId = $this->value($model, $data, 'parent_id');

        if (filled($parentId)) {
            if ($model->exists && $parentId === $model->getKey()) {
                $this->fail('parent_id', 'parent_is_self');
            }

            $parent = ChartOfAccount::query()->findOrFail($parentId);

            if ($parent->account_type !== $this->value($model, $data, 'account_type')) {
                $this->fail('parent_id', 'parent_type_mismatch');
            }

            // No cycles: walk up from the parent; the account itself must not appear.
            for ($ancestor = $parent, $guard = 0; $ancestor && $guard < 50; $guard++) {
                if ($model->exists && $ancestor->getKey() === $model->getKey()) {
                    $this->fail('parent_id', 'parent_cycle');
                }

                $ancestor = $ancestor->parent_id ? ChartOfAccount::query()->find($ancestor->parent_id) : null;
            }
        }

        if ($model->exists && $this->isUsed($model)
            && ((isset($data['code']) && $data['code'] !== $model->code) || (isset($data['account_type']) && $data['account_type'] !== $model->account_type))) {
            $this->fail('code', 'chart_in_use');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter([
            'chart_in_use' => $this->isUsed($model),
            'chart_has_children' => DB::table('chart_of_accounts')->where('parent_id', $model->getKey())->exists(),
        ]));
    }

    private function isUsed(Model $account): bool
    {
        // Across all accounts on purpose: the chart is shared.
        return DB::table('accounting_transaction_entries')->where('account_id', $account->getKey())->exists();
    }
}
