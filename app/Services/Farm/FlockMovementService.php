<?php

namespace App\Services\Farm;

use App\Enums\FlockMovementType;
use App\Enums\PoultryFlockStatus;
use App\Models\PoultryFlock;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class FlockMovementService extends DefaultResourceService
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

        $date = Carbon::parse($this->value($model, $data, 'movement_date'))->startOfDay();

        if ($date->lt($flock->started_at->startOfDay()) || $date->gt(now()->endOfDay())) {
            $this->fail('movement_date', 'date_out_of_range');
        }

        $type = $this->value($model, $data, 'type');
        $type = $type instanceof FlockMovementType ? $type : FlockMovementType::from($type);
        $quantity = (int) $this->value($model, $data, 'quantity');

        // Intake/sale/transfers are positive amounts; only an adjustment may be negative (never zero).
        if ($quantity === 0 || ($type !== FlockMovementType::Adjustment && $quantity < 0)) {
            $this->fail('quantity', 'quantity_invalid');
        }

        return $data;
    }

    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        $this->balance->sync($model->flock_id);
    }

    protected function afterDelete(Model $model, User $user): void
    {
        $this->balance->sync($model->flock_id);
    }
}
