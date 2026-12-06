<?php

namespace App\Services\Finance;

use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Shared, platform-managed catalogues: inventory categories/items and the payroll calendar.
 */
class CatalogService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($model instanceof PayrollPeriod || $creating && isset($data['start_date'], $data['end_date'])) {
            $start = Carbon::parse($this->value($model, $data, 'start_date'));
            $end = Carbon::parse($this->value($model, $data, 'end_date'));

            if ($end->lt($start)) {
                $this->fail('end_date', 'end_before_start');
            }

            $overlap = PayrollPeriod::query()->where('start_date', '<=', $end)->where('end_date', '>=', $start)
                ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

            if ($overlap) {
                $this->fail('start_date', 'period_overlap');
            }
        }

        if ($model instanceof InventoryItem && filled($code = $this->value($model, $data, 'code'))
            && InventoryItem::query()->where('code', $code)->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
            $this->fail('code', 'duplicate_record');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return match (true) {
            $model instanceof InventoryItemCategory => array_keys(array_filter(['category_has_items' => DB::table('inventory_items')->where('category_id', $model->getKey())->exists()])),
            $model instanceof InventoryItem => array_keys(array_filter(['item_in_use' => DB::table('products')->where('inventory_item_id', $model->getKey())->exists()])),
            $model instanceof PayrollPeriod => array_keys(array_filter(['period_in_use' => DB::table('payroll_runs')->where('period_id', $model->getKey())->exists()])),
            default => [],
        };
    }
}
