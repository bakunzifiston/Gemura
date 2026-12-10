<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Species;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\ReferenceDataService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SpeciesResource extends Resource
{
    public function model(): string
    {
        return Species::class;
    }

    public function slug(): string
    {
        return 'species';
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
        return ['sort_order', 'asc'];
    }

    public function searchable(): array
    {
        return ['name', 'code'];
    }

    public function fields(): array
    {
        return [
            Field::text('code', 50)->required(),
            Field::text('name')->required(),
            Field::integer('sort_order', 0, 10000),
            Field::textarea('description'),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['code'][] = Rule::unique('species', 'code')->ignore($record?->getKey());
        $rules['code'][] = $this->uniqueIgnoringCase('code', $record);
        $rules['name'][] = $this->uniqueIgnoringCase('name', $record);

        return $rules;
    }

    public function related(): array
    {
        return [[BreedResource::class, 'species_id', 20]];
    }

    public function service(): DefaultResourceService
    {
        return app(ReferenceDataService::class);
    }
}
