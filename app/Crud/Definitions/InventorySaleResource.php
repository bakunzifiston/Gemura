<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\InventorySaleBuyerType;
use App\Enums\InventorySalePaymentStatus;
use App\Models\Account;
use App\Models\InventorySale;
use App\Models\Product;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use App\Services\Market\InventorySaleService;
use Illuminate\Database\Eloquent\Model;

class InventorySaleResource extends Resource
{
    public function model(): string
    {
        return InventorySale::class;
    }

    public function slug(): string
    {
        return 'inventory-sales';
    }

    public function module(): string
    {
        return 'inventory';
    }

    public function actions(): array
    {
        // A sale is never edited or deleted after the fact: it is paid off. Mistakes are a documented limitation (U27).
        return ['create'];
    }

    public function orderBy(): array
    {
        return ['sale_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('sale_date')->required(),
            Field::relation('product_id', 'product', Product::class)->required()->immutable(),
            Field::enum('buyer_type', InventorySaleBuyerType::class)->required(),
            Field::relation('buyer_account_id', 'buyerAccount', Account::class)->scopedBy(fn ($q) => Counterparties::scopeReachable($q))->hideOnIndex(),
            Field::text('buyer_name')->hideOnIndex(),
            Field::text('buyer_phone', 30)->hideOnIndex(),
            Field::integer('quantity', 1, 1000000)->required(),
            Field::decimal('unit_price', 12, 2, 0, 99999999.99),
            Field::decimal('total_amount', 14, 2)->hideOnForm(),
            Field::decimal('amount_paid', 14, 2)->hideOnForm(),
            Field::enum('payment_status', InventorySalePaymentStatus::class)->hideOnForm(),
            Field::textarea('notes'),
        ];
    }

    public function with(): array
    {
        return ['product', 'buyerAccount'];
    }

    public function title(Model $record): string
    {
        return ($record->sale_date?->format('Y-m-d') ?? '').' · '.($record->product?->name ?? '—');
    }

    public function service(): DefaultResourceService
    {
        return app(InventorySaleService::class);
    }

    public function showPartial(): ?string
    {
        return 'market.sale';
    }

    public function showData(Model $record): array
    {
        return ['outstanding' => bcsub((string) $record->total_amount, (string) $record->amount_paid, 2)];
    }
}
