<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\HealthEventType;
use App\Models\Animal;
use App\Models\AnimalHealth;
use App\Services\Farm\AnimalHealthService;
use App\Services\Farm\DefaultResourceService;

class AnimalHealthResource extends Resource
{
    public function model(): string
    {
        return AnimalHealth::class;
    }

    public function slug(): string
    {
        return 'animal-health';
    }

    public function module(): string
    {
        return 'animals';
    }

    public function orderBy(): array
    {
        return ['event_date', 'desc'];
    }

    public function searchable(): array
    {
        return ['diagnosis', 'treatment', 'medicine_name'];
    }

    public function fields(): array
    {
        return [
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number')->required()->immutable(),
            Field::enum('event_type', HealthEventType::class)->required(),
            Field::datetime('event_date')->required(),
            Field::textarea('description')->required()->hideOnIndex(),
            Field::text('diagnosis', 500)->hideOnIndex(),
            Field::text('treatment', 500)->hideOnIndex(),
            Field::text('medicine_name', 200),
            Field::text('dosage', 200)->hideOnIndex(),
            Field::text('administered_by', 200)->hideOnIndex(),
            Field::text('vet_first_name', 120)->hideOnIndex(),
            Field::text('vet_last_name', 120)->hideOnIndex(),
            Field::text('vet_phone', 30)->hideOnIndex(),
            Field::decimal('cost', 10, 2, 0)->hideOnIndex(),
            Field::datetime('next_due_date'),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(AnimalHealthService::class);
    }
}
