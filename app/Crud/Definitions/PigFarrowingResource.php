<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Animal;
use App\Models\Farm;
use App\Models\PigBatch;
use App\Models\PigFarrowing;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\PigFarrowingService;

class PigFarrowingResource extends Resource
{
    public function model(): string
    {
        return PigFarrowing::class;
    }

    public function slug(): string
    {
        return 'pig-farrowings';
    }

    public function module(): string
    {
        return 'pigs';
    }

    public function orderBy(): array
    {
        return ['farrowing_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::date('farrowing_date')->required(),
            Field::relation('sow_animal_id', 'sowAnimal', Animal::class, 'tag_number'),
            Field::relation('pig_batch_id', 'pigBatch', PigBatch::class),
            Field::relation('farm_id', 'farm', Farm::class)->hideOnIndex(),
            Field::integer('live_born', 0, 100),
            Field::integer('stillborn', 0, 100),
            Field::integer('mummified', 0, 100),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(PigFarrowingService::class);
    }
}
