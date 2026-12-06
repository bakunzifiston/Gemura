<?php

namespace App\Services\Farm;

use App\Enums\PigBatchStatus;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PigBatchWeightService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $batch = PigBatch::query()->findOrFail($this->value($model, $data, 'batch_id'));

        if ($batch->status !== PigBatchStatus::Active) {
            $this->fail('batch_id', 'batch_not_active');
        }

        $date = Carbon::parse($this->value($model, $data, 'weighed_date'))->startOfDay();

        if ($date->lt($batch->started_at->startOfDay()) || $date->gt(now()->endOfDay())) {
            $this->fail('weighed_date', 'date_out_of_range');
        }

        $duplicate = PigBatchWeight::query()->where('batch_id', $batch->getKey())->whereDate('weighed_date', $date)
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

        if ($duplicate) {
            $this->fail('weighed_date', 'duplicate_record');
        }

        $weighed = $this->value($model, $data, 'animals_weighed');

        if ($weighed !== null && (int) $weighed > max((int) $batch->opening_head_count, (int) $batch->current_head_count)) {
            $this->fail('animals_weighed', 'weighed_exceeds_batch');
        }

        $avg = (float) $this->value($model, $data, 'avg_weight_kg');
        $min = $this->value($model, $data, 'min_weight_kg');
        $max = $this->value($model, $data, 'max_weight_kg');

        if (($min !== null && (float) $min > $avg) || ($max !== null && (float) $max < $avg) || ($min !== null && $max !== null && (float) $min > (float) $max)) {
            $this->fail('avg_weight_kg', 'weights_inconsistent');
        }

        if (blank($this->value($model, $data, 'weight_band'))) {
            $data['weight_band'] = $this->suggestBand($avg);
        }

        return $data;
    }

    public function suggestBand(float $avgKg): ?string
    {
        foreach (config('livestock.pig_weight_bands') as [$upper, $label]) {
            if ($upper === null || $avgKg < $upper) {
                return $label;
            }
        }

        return null;
    }
}
