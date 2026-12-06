<?php

namespace App\Services\Dairy;

use App\Crud\Resource;
use App\Models\MccCoolingTankProfile;
use App\Models\MccFacilitySnapshot;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * The facility status is the CURRENT state of the account's tanks and power (one row per account,
 * enforced by a unique index): recording a new observation updates it. Tank usage is derived from
 * the registered tank capacity when only litres are entered.
 */
class MccFacilitySnapshotService extends DefaultResourceService
{
    public function create(Resource $resource, array $data, User $user): Model
    {
        $existing = MccFacilitySnapshot::query()->first();

        return $existing ? $this->update($resource, $existing, $data, $user) : parent::create($resource, $data, $user);
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if (Carbon::parse($this->value($model, $data, 'observed_at'))->gt(now()->addMinutes(5))) {
            $this->fail('observed_at', 'date_in_future');
        }

        $capacity = (string) MccCoolingTankProfile::query()->sum('capacity_litres');
        $litres = $this->value($model, $data, 'tank_used_litres');

        if (filled($litres) && bccomp($capacity, '0', 3) > 0) {
            if (bccomp((string) $litres, $capacity, 3) > 0) {
                $this->fail('tank_used_litres', 'tank_over_capacity');
            }

            if (blank($data['tank_used_pct'] ?? null)) {
                $data['tank_used_pct'] = bcmul(bcdiv((string) $litres, $capacity, 6), '100', 2);
            }
        }

        return $data;
    }
}
