<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Breed;
use App\Models\Species;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\ReferenceDataService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class BreedResource extends Resource
{
    public function model(): string
    {
        return Breed::class;
    }

    public function slug(): string
    {
        return 'breeds';
    }

    public function module(): string
    {
        return 'platform.reference_data';
    }

    public function scope(): string
    {
        return 'platform';
    }

    public function orderBy(): array
    {
        return ['name', 'asc'];
    }

    public function searchable(): array
    {
        return ['name', 'code'];
    }

    public function fields(): array
    {
        return [
            Field::relation('species_id', 'species', Species::class)->required(),
            Field::text('code', 50)->required(),
            Field::text('name')->required(),
            Field::textarea('description'),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['code'][] = Rule::unique('breeds', 'code')->ignore($record?->getKey());
        $rules['code'][] = $this->uniqueIgnoringCase('code', $record);

        return $rules;
    }

    public function service(): DefaultResourceService
    {
        return app(ReferenceDataService::class);
    }
}
