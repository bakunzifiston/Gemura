<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\MilkRejectionReason;
use App\Services\Farm\DefaultResourceService;
use App\Services\Farm\ReferenceDataService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class MilkRejectionReasonResource extends Resource
{
    public function model(): string
    {
        return MilkRejectionReason::class;
    }

    public function slug(): string
    {
        return 'rejection-reasons';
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

    public function fields(): array
    {
        return [
            Field::text('name')->required(),
            Field::textarea('description'),
            Field::integer('sort_order', 0, 10000),
            Field::boolean('is_active')->default(true),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['name'][] = Rule::unique('milk_rejection_reasons', 'name')->ignore($record?->getKey());
        $rules['name'][] = $this->uniqueIgnoringCase('name', $record);

        return $rules;
    }

    public function service(): DefaultResourceService
    {
        return app(ReferenceDataService::class);
    }
}
