<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\PigBatchWeightService;

class PigBatchWeightResource extends Resource
{
    public function model(): string
    {
        return PigBatchWeight::class;
    }

    public function slug(): string
    {
        return 'pig-weights';
    }

    public function module(): string
    {
        return 'pigs';
    }

    public function orderBy(): array
    {
        return ['weighed_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('batch_id', 'batch', PigBatch::class)->required()->immutable(),
            Field::date('weighed_date')->required(),
            Field::integer('animals_weighed', 1, 1000000),
            Field::decimal('avg_weight_kg', 8, 2, 0.01, 1000)->required(),
            Field::decimal('min_weight_kg', 8, 2, 0.01, 1000),
            Field::decimal('max_weight_kg', 8, 2, 0.01, 1000),
            Field::text('weight_band', 64),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(PigBatchWeightService::class);
    }
}
