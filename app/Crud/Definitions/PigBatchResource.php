<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\PigBatchStatus;
use App\Models\Breed;
use App\Models\Farm;
use App\Models\PigBatch;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\PigBatchService;
use Illuminate\Database\Eloquent\Model;

class PigBatchResource extends Resource
{
    public function model(): string
    {
        return PigBatch::class;
    }

    public function slug(): string
    {
        return 'pigs';
    }

    public function module(): string
    {
        return 'pigs';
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
            Field::enum('status', PigBatchStatus::class)->required()->default(PigBatchStatus::Active),
            Field::textarea('notes'),
        ];
    }

    public function related(): array
    {
        return [
            [PigBatchWeightResource::class, 'batch_id', 10],
            [PigFarrowingResource::class, 'pig_batch_id', 10],
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(PigBatchService::class);
    }

    public function showPartial(): ?string
    {
        return 'farm.pig-batch';
    }

    public function showData(Model $record): array
    {
        $weights = $record->pigBatchWeights()->orderBy('weighed_date')->get(['weighed_date', 'avg_weight_kg', 'min_weight_kg', 'max_weight_kg']);

        return [
            'has_data' => $weights->isNotEmpty(),
            'chart' => [
                'type' => 'line',
                'data' => [
                    'labels' => $weights->map(fn ($w) => $w->weighed_date->format('Y-m-d'))->all(),
                    'datasets' => [
                        ['label' => __('resources.pig-weights.fields.avg_weight_kg'), 'data' => $weights->map(fn ($w) => (float) $w->avg_weight_kg)->all(), 'borderColor' => '#047857', 'tension' => 0.2],
                        ['label' => __('resources.pig-weights.fields.min_weight_kg'), 'data' => $weights->map(fn ($w) => $w->min_weight_kg === null ? null : (float) $w->min_weight_kg)->all(), 'borderColor' => '#94a3b8', 'borderDash' => [4, 4]],
                        ['label' => __('resources.pig-weights.fields.max_weight_kg'), 'data' => $weights->map(fn ($w) => $w->max_weight_kg === null ? null : (float) $w->max_weight_kg)->all(), 'borderColor' => '#94a3b8', 'borderDash' => [4, 4]],
                    ],
                ],
            ],
        ];
    }
}
