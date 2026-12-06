<?php

namespace App\Services\Farm;

use App\Enums\PoultryFlockStatus;
use App\Models\FlockDailyRecord;
use App\Models\PoultryFlock;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class FlockDailyRecordService extends DefaultResourceService
{
    public function __construct(AuditLogger $audit, private readonly FlockBalanceService $balance)
    {
        parent::__construct($audit);
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $flockId = $this->value($model, $data, 'flock_id');
        $this->balance->lock($flockId);
        $flock = PoultryFlock::query()->findOrFail($flockId);

        if ($flock->status !== PoultryFlockStatus::Active) {
            $this->fail('flock_id', 'flock_not_active');
        }

        $date = Carbon::parse($this->value($model, $data, 'record_date'))->startOfDay();

        if ($date->lt($flock->started_at->startOfDay()) || $date->gt(now()->endOfDay())) {
            $this->fail('record_date', 'date_out_of_range');
        }

        $duplicate = FlockDailyRecord::query()->where('flock_id', $flockId)->whereDate('record_date', $date)
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

        if ($duplicate) {
            $this->fail('record_date', 'duplicate_record');
        }

        foreach (['eggs_collected', 'mortality_count'] as $key) {
            if ($creating || array_key_exists($key, $data)) {
                $data[$key] = (int) ($data[$key] ?? 0);
            }
        }

        return $data;
    }

    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        $this->balance->sync($model->flock_id, 'mortality_count');
    }

    protected function afterDelete(Model $model, User $user): void
    {
        $this->balance->sync($model->flock_id, 'mortality_count');
    }
}
