<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\FarmProductionMode;
use App\Enums\FarmStatus;
use App\Models\Farm;
use App\Models\Species;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\FarmService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class FarmResource extends Resource
{
    public function model(): string
    {
        return Farm::class;
    }

    public function slug(): string
    {
        return 'farms';
    }

    public function module(): string
    {
        return 'farms';
    }

    public function searchable(): array
    {
        return ['name', 'code', 'location'];
    }

    public function fields(): array
    {
        return [
            Field::text('code', 50),
            Field::text('name')->required(),
            Field::enum('status', FarmStatus::class)->required()->default(FarmStatus::Active),
            Field::text('location')->hideOnIndex(),
            Field::textarea('description'),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['code'][] = Rule::unique('farms', 'code')->ignore($record?->getKey());

        return $rules;
    }

    public function related(): array
    {
        return [
            [AnimalResource::class, 'farm_id', 10],
            [PoultryFlockResource::class, 'farm_id', 5],
            [PigBatchResource::class, 'farm_id', 5],
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(FarmService::class);
    }

    public function showPartial(): ?string
    {
        return 'farm.focus';
    }

    public function showData(Model $record): array
    {
        return [
            'focus' => $record->farmSpeciesFocus()->with('species')->get(),
            'species' => Species::query()->orderBy('name')->get(['id', 'name']),
            'modes' => FarmProductionMode::cases(),
        ];
    }
}
