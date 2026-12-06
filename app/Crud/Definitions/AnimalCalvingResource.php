<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\AnimalGender;
use App\Enums\CalvingOutcome;
use App\Models\Animal;
use App\Models\AnimalCalving;
use App\Services\Farm\AnimalCalvingService;
use App\Services\Farm\DefaultResourceService;

class AnimalCalvingResource extends Resource
{
    public function model(): string
    {
        return AnimalCalving::class;
    }

    public function slug(): string
    {
        return 'animal-calving';
    }

    public function module(): string
    {
        return 'animals';
    }

    public function orderBy(): array
    {
        return ['calving_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('mother_id', 'mother', Animal::class, 'tag_number')->required()->immutable(),
            Field::date('calving_date')->required(),
            Field::enum('outcome', CalvingOutcome::class)->required(),
            Field::relation('calf_id', 'calf', Animal::class, 'tag_number'),
            Field::enum('gender', AnimalGender::class)->hideOnIndex(),
            Field::decimal('weight_kg', 6, 2, 0.01, 150)->hideOnIndex(),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(AnimalCalvingService::class);
    }
}
