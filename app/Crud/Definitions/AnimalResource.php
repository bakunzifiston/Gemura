<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\AnimalGender;
use App\Enums\AnimalSource;
use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\Farm;
use App\Models\Species;
use App\Services\Farm\AnimalService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AnimalResource extends Resource
{
    public function model(): string
    {
        return Animal::class;
    }

    public function slug(): string
    {
        return 'animals';
    }

    public function module(): string
    {
        return 'animals';
    }

    public function searchable(): array
    {
        return ['tag_number', 'name'];
    }

    public function fields(): array
    {
        return [
            Field::text('tag_number', 50),
            Field::text('name', 120),
            Field::relation('species_id', 'species', Species::class)->required(),
            Field::relation('breed_id', 'breed', Breed::class, 'name', 'species_id', 'species_id')->required()->hideOnIndex(),
            Field::enum('gender', AnimalGender::class)->required(),
            Field::date('date_of_birth')->required()->rules(['before_or_equal:today']),
            Field::enum('source', AnimalSource::class)->required()->hideOnIndex(),
            Field::enum('status', AnimalStatus::class)->required()->default(AnimalStatus::Active),
            Field::relation('farm_id', 'farm', Farm::class),
            Field::relation('mother_id', 'mother', Animal::class, 'tag_number')->hideOnIndex(),
            Field::relation('father_id', 'father', Animal::class, 'tag_number')->hideOnIndex(),
            Field::date('purchase_date')->hideOnIndex(),
            Field::decimal('purchase_price', 10, 2, 0)->hideOnIndex(),
            Field::textarea('notes'),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['tag_number'][] = Rule::unique('animals', 'tag_number')
            ->where('account_id', app(ActiveAccountContext::class)->accountId())
            ->ignore($record?->getKey());

        return $rules;
    }

    public function related(): array
    {
        return [
            [AnimalWeightResource::class, 'animal_id', 5],
            [AnimalHealthResource::class, 'animal_id', 5],
            [AnimalBreedingResource::class, 'animal_id', 5],
            [AnimalCalvingResource::class, 'mother_id', 5],
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(AnimalService::class);
    }

    public function showPartial(): ?string
    {
        return 'farm.animal';
    }

    public function showData(Model $record): array
    {
        $weights = $record->animalWeights()->orderBy('recorded_at')->get(['recorded_at', 'weight_kg']);

        return [
            'chart' => [
                'type' => 'line',
                'data' => [
                    'labels' => $weights->map(fn ($w) => $w->recorded_at->format('Y-m-d'))->all(),
                    'datasets' => [['label' => 'kg', 'data' => $weights->map(fn ($w) => (float) $w->weight_kg)->all(), 'borderColor' => '#047857', 'tension' => 0.2]],
                ],
                'options' => ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => false]]],
            ],
            'has_weights' => $weights->isNotEmpty(),
            'has_photo' => filled($record->photo_url),
        ];
    }
}
