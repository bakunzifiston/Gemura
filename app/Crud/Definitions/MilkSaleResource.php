<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\MilkSaleStatus;
use App\Models\Account;
use App\Models\Animal;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Services\Dairy\Counterparties;
use App\Services\Dairy\MilkSaleService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MilkSaleResource extends Resource
{
    public function model(): string
    {
        return MilkSale::class;
    }

    public function slug(): string
    {
        return 'milk-sales';
    }

    public function module(): string
    {
        return 'sales';
    }

    public function actions(): array
    {
        // A sale is never deleted: it is cancelled/rejected/marked deleted through its status.
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['sale_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('sale_at')->required()->rules(['before_or_equal:'.now()->addHour()->toDateTimeString()]),
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->immutable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::relation('customer_account_id', 'customerAccount', Account::class)->required()->immutable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::decimal('quantity', 10, 2, 0.01, 1000000)->required(),
            Field::decimal('unit_price', 10, 2, 0, 1000000),
            Field::computed('total_amount', 'decimal'),
            Field::enum('status', MilkSaleStatus::class)->hideOnForm(),
            Field::text('payment_status', 20)->hideOnForm(),
            Field::decimal('amount_paid', 10, 2)->hideOnForm(),
            Field::computed('outstanding', 'decimal'),
            Field::relation('milk_production_id', 'milkProduction', MilkProduction::class, 'production_date')->hideOnIndex(),
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number')->hideOnIndex(),
            Field::relation('mcc_gate_delivery_id', 'mccGateDelivery', MccGateDelivery::class, 'arrived_at')->hideOnIndex()->immutable(),
            Field::relation('mcc_manifest_line_id', 'mccManifestLine', MccManifestLine::class, 'container_id')->hideOnIndex()->immutable(),
            Field::textarea('notes'),
        ];
    }

    public function customizeQuery(Builder $query): Builder
    {
        return $query->select('milk_sales.*')->selectRaw('milk_sales.quantity * milk_sales.unit_price as total_amount')
            ->selectRaw("case when milk_sales.status = 'accepted' then milk_sales.quantity * milk_sales.unit_price - milk_sales.amount_paid end as outstanding");
    }

    public function title(Model $record): string
    {
        return ($record->sale_at?->format('Y-m-d') ?? '').' · '.($record->supplierAccount?->name ?? '—');
    }

    public function service(): DefaultResourceService
    {
        return app(MilkSaleService::class);
    }

    public function showPartial(): ?string
    {
        return 'dairy.sale';
    }

    public function showData(Model $record): array
    {
        return [
            'total' => bcmul((string) $record->quantity, (string) $record->unit_price, 2),
            'outstanding' => bcsub(bcmul((string) $record->quantity, (string) $record->unit_price, 2), (string) $record->amount_paid, 2),
            'payments' => $record->payment_history ?? [],
            'methods' => MilkSaleService::METHODS,
            'transitions' => MilkSaleService::allowedTransitions($record),
        ];
    }
}
