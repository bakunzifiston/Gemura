<?php

namespace App\Services\Farm;

use App\Enums\PigBatchStatus;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Models\PigFarrowing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PigBatchService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($creating) {
            $data['current_head_count'] = (int) $data['opening_head_count'];
        } elseif ($earliest = PigBatchWeight::query()->where('batch_id', $model->getKey())->min('weighed_date')) {
            if (Carbon::parse($this->value($model, $data, 'started_at'))->startOfDay()->gt(Carbon::parse($earliest)->startOfDay())) {
                $this->fail('started_at', 'started_after_history');
            }
        }

        if (blank($this->value($model, $data, 'code'))) {
            $data['code'] = 'PB-'.Str::upper(Str::random(6));
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter([
            'batch_has_history' => PigBatchWeight::query()->where('batch_id', $model->getKey())->exists()
                || PigFarrowing::query()->where('pig_batch_id', $model->getKey())->exists(),
        ]));
    }

    /**
     * Changes the head count. The schema has no pig movement ledger, so every change is an
     * explicit, reasoned, audited adjustment (never an edit of the number).
     */
    public function adjustHeadCount(PigBatch $batch, int $newCount, string $reason, User $user): PigBatch
    {
        return DB::transaction(function () use ($batch, $newCount, $reason, $user) {
            DB::table('pig_batches')->where('id', $batch->getKey())->lockForUpdate()->first();
            $batch = PigBatch::query()->findOrFail($batch->getKey());

            if ($batch->status !== PigBatchStatus::Active) {
                $this->fail('new_count', 'batch_not_active');
            }

            if ($newCount < 0) {
                $this->fail('new_count', 'quantity_invalid');
            }

            $before = (int) $batch->current_head_count;
            DB::table('pig_batches')->where('id', $batch->getKey())->update(['current_head_count' => $newCount, 'updated_at' => now()]);

            $this->audit->record('pigs.head_count_adjusted', 'pig_batches', (string) $batch->getKey(), $user, [
                'before' => $before, 'after' => $newCount, 'reason' => $reason,
            ]);

            return PigBatch::query()->findOrFail($batch->getKey());
        });
    }
}
