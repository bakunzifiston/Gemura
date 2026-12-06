<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\MccFacilitySnapshot;
use App\Services\Dairy\MccFacilitySnapshotService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccFacilitySnapshotResource extends Resource
{
    public function model(): string
    {
        return MccFacilitySnapshot::class;
    }

    public function slug(): string
    {
        return 'facility-status';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function actions(): array
    {
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['observed_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('observed_at')->required()->default(now()),
            Field::decimal('cooling_temperature_c', 6, 2, -20, 60),
            Field::decimal('tank_used_litres', 12, 3, 0, 1000000),
            Field::decimal('tank_used_pct', 6, 2, 0, 100),
            Field::text('power_status', 60),
            Field::text('generator_status', 60),
            Field::decimal('generator_fuel_pct', 6, 2, 0, 100),
            Field::text('source', 60)->default('manual'),
        ];
    }

    public function title(Model $record): string
    {
        return __('resources.facility-status.title');
    }

    public function service(): DefaultResourceService
    {
        return app(MccFacilitySnapshotService::class);
    }
}
