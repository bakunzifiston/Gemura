<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\OrderStatus;
use App\Models\Account;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;

/** Orders are placed from the marketplace and moved along by the seller; never edited generically. */
class OrderResource extends Resource
{
    public function model(): string
    {
        return Order::class;
    }

    public function slug(): string
    {
        return 'orders';
    }

    public function module(): string
    {
        return 'orders';
    }

    public function actions(): array
    {
        return [];
    }

    public function fields(): array
    {
        return [
            Field::datetime('created_at'),
            Field::relation('account_id', 'account', Account::class),
            Field::relation('seller_id', 'seller', Account::class),
            Field::enum('status', OrderStatus::class),
            Field::decimal('total_amount', 14, 2),
            Field::textarea('shipping_address')->hideOnIndex(),
        ];
    }

    public function related(): array
    {
        return [[OrderItemResource::class, 'order_id', 50]];
    }

    public function title(Model $record): string
    {
        return ($record->created_at?->format('Y-m-d') ?? '').' · '.number_format((float) $record->total_amount, 2);
    }

    public function showPartial(): ?string
    {
        return 'market.order';
    }

    public function showData(Model $record): array
    {
        $active = app(ActiveAccountContext::class)->accountId();

        return ['isSeller' => $record->seller_id === $active, 'isBuyer' => $record->account_id === $active, 'sales' => $record->inventorySales()->get()];
    }
}
