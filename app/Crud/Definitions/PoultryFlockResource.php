<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\PoultryFlockStatus;
use App\Models\Breed;
use App\Models\Farm;
use App\Models\FlockDailyRecord;
use App\Models\PoultryFlock;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\PoultryFlockService;
use Illuminate\Database\Eloquent\Model;

class PoultryFlockResource extends Resource
{
    public function model(): string
    {
        return PoultryFlock::class;
    }

    public function slug(): string
    {
        return 'poultry';
    }

    public function module(): string
    {
        return 'poultry';
    }

    public function searchable(): array
    {
        return ['name', 'code'];
    }

    public function fields(): array
    {
        return [
            Field::text('code', 50)->hideOnIndex(),
            Field::text('name')->required(),
            Field::relation('farm_id', 'farm', Farm::class),
            Field::relation('breed_id', 'breed', Breed::class)->hideOnIndex(),
            Field::date('started_at')->required(),
            Field::integer('opening_head_count', 0, 1000000)->required()->immutable(),
            Field::integer('current_head_count')->hideOnForm(),
            Field::enum('status', PoultryFlockStatus::class)->required()->default(PoultryFlockStatus::Active),
            Field::textarea('notes'),
        ];
    }

    public function related(): array
    {
        return [
            [FlockDailyRecordResource::class, 'flock_id', 10],
            [FlockMovementResource::class, 'flock_id', 10],
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(PoultryFlockService::class);
    }

    public function showPartial(): ?string
    {
        return 'farm.flock';
    }

    public function showData(Model $record): array
    {
        $days = FlockDailyRecord::query()->where('flock_id', $record->getKey())->orderByDesc('record_date')->limit(60)->get()->reverse()->values();

        return [
            'has_data' => $days->isNotEmpty(),
            'chart' => [
                'type' => 'bar',
                'data' => [
                    'labels' => $days->map(fn ($d) => $d->record_date->format('m-d'))->all(),
                    'datasets' => [
                        ['label' => __('resources.flock-records.fields.eggs_collected'), 'data' => $days->map(fn ($d) => (int) $d->eggs_collected)->all(), 'backgroundColor' => '#10b981'],
                        ['label' => __('resources.flock-records.fields.mortality_count'), 'data' => $days->map(fn ($d) => (int) $d->mortality_count)->all(), 'backgroundColor' => '#ef4444'],
                    ],
                ],
                'options' => ['scales' => ['y' => ['beginAtZero' => true]]],
            ],
        ];
    }
}
