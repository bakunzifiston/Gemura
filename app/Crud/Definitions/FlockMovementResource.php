<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\FlockMovementType;
use App\Models\FlockMovement;
use App\Models\PoultryFlock;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\FlockMovementService;

class FlockMovementResource extends Resource
{
    public function model(): string
    {
        return FlockMovement::class;
    }

    public function slug(): string
    {
        return 'flock-movements';
    }

    public function module(): string
    {
        return 'poultry';
    }

    public function orderBy(): array
    {
        return ['movement_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('flock_id', 'flock', PoultryFlock::class)->required()->immutable(),
            Field::date('movement_date')->required(),
            Field::enum('type', FlockMovementType::class)->required(),
            Field::integer('quantity', -1000000, 1000000)->required(),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(FlockMovementService::class);
    }
}
