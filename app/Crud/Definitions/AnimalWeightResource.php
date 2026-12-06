<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Animal;
use App\Models\AnimalWeight;
use App\Services\Farm\AnimalWeightService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Builder;

class AnimalWeightResource extends Resource
{
    public function model(): string
    {
        return AnimalWeight::class;
    }

    public function slug(): string
    {
        return 'animal-weights';
    }

    public function module(): string
    {
        return 'animals';
    }

    public function orderBy(): array
    {
        return ['recorded_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number')->required()->immutable(),
            Field::decimal('weight_kg', 6, 2, 0.01, 3000)->required(),
            Field::datetime('recorded_at')->required(),
            Field::computed('change_kg', 'decimal'),
            Field::textarea('notes'),
        ];
    }

    /** Change since the animal's previous weighing (window function; read-only column). */
    public function customizeQuery(Builder $query): Builder
    {
        return $query->select('animal_weights.*')
            ->selectRaw('animal_weights.weight_kg - lag(animal_weights.weight_kg) over (partition by animal_weights.animal_id order by animal_weights.recorded_at) as change_kg');
    }

    public function service(): DefaultResourceService
    {
        return app(AnimalWeightService::class);
    }
}
