<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\InventoryItemCategory;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\CatalogService;

class InventoryItemCategoryResource extends Resource
{
    public function model(): string
    {
        return InventoryItemCategory::class;
    }

    public function slug(): string
    {
        return 'inventory-categories';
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
        ];
    }

    public function related(): array
    {
        return [[InventoryItemResource::class, 'category_id', 20]];
    }

    public function service(): DefaultResourceService
    {
        return app(CatalogService::class);
    }
}
