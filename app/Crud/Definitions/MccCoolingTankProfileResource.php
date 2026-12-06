<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\MccCoolingTankProfile;
use App\Services\Dairy\MccCoolingTankService;
use App\Services\Farm\DefaultResourceService;

class MccCoolingTankProfileResource extends Resource
{
    public function model(): string
    {
        return MccCoolingTankProfile::class;
    }

    public function slug(): string
    {
        return 'cooling-tanks';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function orderBy(): array
    {
        return ['tank_number', 'asc'];
    }

    public function fields(): array
    {
        return [
            Field::text('tank_number', 120)->required(),
            Field::decimal('capacity_litres', 12, 3, 0.001, 1000000)->required(),
            Field::text('condition', 60),
            Field::text('year_or_age', 120),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(MccCoolingTankService::class);
    }
}
