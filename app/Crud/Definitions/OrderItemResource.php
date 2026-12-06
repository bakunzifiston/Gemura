<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class OrderItemResource extends Resource
{
    public function model(): string
    {
        return OrderItem::class;
    }

    public function slug(): string
    {
        return 'order-items';
    }

    public function module(): string
    {
        return 'orders';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['created_at', 'asc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('order_id', 'order', Order::class, 'id')->hideOnIndex(),
            Field::relation('product_id', 'product', Product::class),
            Field::integer('quantity'),
            Field::decimal('price', 12, 2),
        ];
    }

    public function title(Model $record): string
    {
        return ($record->product?->name ?? '—').' × '.$record->quantity;
    }
}
