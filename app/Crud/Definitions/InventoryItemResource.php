<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\CatalogService;

class InventoryItemResource extends Resource
{
    public function model(): string
    {
        return InventoryItem::class;
    }

    public function slug(): string
    {
        return 'inventory-items';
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
            Field::text('name')->required(),
            Field::text('code', 60),
            Field::relation('category_id', 'category', InventoryItemCategory::class)->required(),
            Field::text('unit', 30),
            Field::boolean('is_active')->default(true),
            Field::integer('sort_order', 0, 10000),
            Field::textarea('description'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(CatalogService::class);
    }
}
