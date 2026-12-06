<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\BreedingMethod;
use App\Enums\BreedingOutcome;
use App\Models\Animal;
use App\Models\AnimalBreeding;
use App\Services\Farm\AnimalBreedingService;
use App\Services\Farm\DefaultResourceService;

class AnimalBreedingResource extends Resource
{
    public function model(): string
    {
        return AnimalBreeding::class;
    }

    public function slug(): string
    {
        return 'animal-breeding';
    }

    public function module(): string
    {
        return 'animals';
    }

    public function orderBy(): array
    {
        return ['breeding_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number')->required()->immutable(),
            Field::date('heat_date')->hideOnIndex(),
            Field::date('breeding_date')->required(),
            Field::enum('method', BreedingMethod::class)->required(),
            Field::relation('bull_animal_id', 'bullAnimal', Animal::class, 'tag_number')->hideOnIndex(),
            Field::text('bull_name', 120)->hideOnIndex(),
            Field::text('semen_code', 120)->hideOnIndex(),
            Field::date('expected_calving_date'),
            Field::enum('outcome', BreedingOutcome::class),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(AnimalBreedingService::class);
    }
}
