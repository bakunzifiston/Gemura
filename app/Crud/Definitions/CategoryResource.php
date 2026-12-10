<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Category;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\CatalogService;
use Illuminate\Database\Eloquent\Model;

class CategoryResource extends Resource
{
    public function model(): string
    {
        return Category::class;
    }

    public function slug(): string
    {
        return 'categories';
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

    public function fields(): array
    {
        return [Field::text('name')->required(), Field::textarea('description')];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['name'][] = $this->uniqueIgnoringCase('name', $record);

        return $rules;
    }

    public function service(): DefaultResourceService
    {
        return app(CatalogService::class);
    }
}
