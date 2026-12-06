<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\FlockDailyRecord;
use App\Models\PoultryFlock;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\FlockDailyRecordService;

class FlockDailyRecordResource extends Resource
{
    public function model(): string
    {
        return FlockDailyRecord::class;
    }

    public function slug(): string
    {
        return 'flock-records';
    }

    public function module(): string
    {
        return 'poultry';
    }

    public function orderBy(): array
    {
        return ['record_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('flock_id', 'flock', PoultryFlock::class)->required()->immutable(),
            Field::date('record_date')->required(),
            Field::integer('eggs_collected', 0, 1000000),
            Field::integer('mortality_count', 0, 1000000),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(FlockDailyRecordService::class);
    }
}
