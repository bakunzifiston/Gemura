<?php

namespace App\Services\Farm;

use App\Models\FlockDailyRecord;
use App\Models\FlockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PoultryFlockService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($creating) {
            // Nothing has happened yet: the balance is the opening head count.
            $data['current_head_count'] = (int) $data['opening_head_count'];
        } else {
            $earliest = collect([
                FlockMovement::query()->where('flock_id', $model->getKey())->min('movement_date'),
                FlockDailyRecord::query()->where('flock_id', $model->getKey())->min('record_date'),
            ])->filter()->min();

            if ($earliest && Carbon::parse($this->value($model, $data, 'started_at'))->startOfDay()->gt(Carbon::parse($earliest)->startOfDay())) {
                $this->fail('started_at', 'started_after_history');
            }
        }

        if (blank($this->value($model, $data, 'code'))) {
            $data['code'] = 'PF-'.Str::upper(Str::random(6));
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter([
            'flock_has_history' => FlockMovement::query()->where('flock_id', $model->getKey())->exists()
                || FlockDailyRecord::query()->where('flock_id', $model->getKey())->exists(),
        ]));
    }
}
