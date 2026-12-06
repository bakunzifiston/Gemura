<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Services\Farm\DefaultResourceService;
use App\Services\Market\ProductService;
use Illuminate\Database\Eloquent\Model;

class ProductResource extends Resource
{
    public function model(): string
    {
        return Product::class;
    }

    public function slug(): string
    {
        return 'products';
    }

    public function module(): string
    {
        return 'inventory';
    }

    public function orderBy(): array
    {
        return ['name', 'asc'];
    }

    public function searchable(): array
    {
        return ['name', 'description'];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required(),
            Field::textarea('description'),
            Field::decimal('price', 12, 2, 0, 99999999.99)->required(),
            Field::integer('stock_quantity')->hideOnForm(),
            Field::integer('min_stock_level', 0, 1000000),
            Field::enum('status', ProductStatus::class)->required()->default('active'),
            Field::boolean('is_listed_in_marketplace'),
            Field::relation('inventory_item_id', 'inventoryItem', InventoryItem::class)->hideOnIndex(),
        ];
    }

    public function with(): array
    {
        return ['inventoryItem'];
    }

    public function related(): array
    {
        return [[InventoryMovementResource::class, 'product_id', 15], [InventorySaleResource::class, 'product_id', 10]];
    }

    public function service(): DefaultResourceService
    {
        return app(ProductService::class);
    }

    public function showPartial(): ?string
    {
        return 'market.product';
    }

    public function showData(Model $record): array
    {
        $record->loadMissing(['productCategories.category', 'productImages']);

        return [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'selected' => $record->productCategories->pluck('category_id')->all(),
            'images' => $record->productImages->sortBy([['is_primary', 'desc'], ['sort_order', 'asc']])->values(),
            'low' => $record->min_stock_level !== null && (int) $record->stock_quantity <= (int) $record->min_stock_level,
        ];
    }
}
