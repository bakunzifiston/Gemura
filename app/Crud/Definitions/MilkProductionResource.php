<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Animal;
use App\Models\Farm;
use App\Models\MilkProduction;
use App\Services\Dairy\MilkProductionService;
use App\Services\Farm\DefaultResourceService;

class MilkProductionResource extends Resource
{
    public const SESSIONS = ['morning', 'midday', 'evening', 'night', 'other'];

    public function model(): string
    {
        return MilkProduction::class;
    }

    public function slug(): string
    {
        return 'milk-production';
    }

    public function module(): string
    {
        return 'milk_production';
    }

    public function orderBy(): array
    {
        return ['production_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::date('production_date')->required()->rules(['before_or_equal:today']),
            Field::text('session', 32)->required()->rules(['in:'.implode(',', self::SESSIONS)]),
            Field::decimal('quantity_litres', 10, 2, 0.01, 100000)->required(),
            Field::relation('farm_id', 'farm', Farm::class),
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number'),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(MilkProductionService::class);
    }
}
