<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\InventoryMovementReferenceType;
use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

/** The stock ledger. Read-only: movements are written by StockService only. */
class InventoryMovementResource extends Resource
{
    public function model(): string
    {
        return InventoryMovement::class;
    }

    public function slug(): string
    {
        return 'inventory-movements';
    }

    public function module(): string
    {
        return 'inventory';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['movement_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('movement_date'),
            Field::relation('product_id', 'product', Product::class),
            Field::enum('movement_type', InventoryMovementType::class),
            Field::integer('quantity'),
            Field::decimal('unit_price', 12, 2),
            Field::enum('reference_type', InventoryMovementReferenceType::class)->hideOnIndex(),
            Field::text('description')->hideOnIndex(),
        ];
    }

    public function title(Model $record): string
    {
        return ($record->movement_date?->format('Y-m-d H:i') ?? '').' · '.($record->product?->name ?? '—');
    }
}
