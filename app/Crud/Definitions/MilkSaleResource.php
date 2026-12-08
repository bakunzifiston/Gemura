<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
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
use Illuminate\Support\Facades\Gate;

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
            // The list shows ONE account per row (the other party) and whether we sold or bought.
            Field::computed('counterparty')->hideOnShow(),
            Field::computed('sale_direction')->hideOnShow(),
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->immutable()->hideOnIndex()->notFilterable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::relation('customer_account_id', 'customerAccount', Account::class)->required()->immutable()->hideOnIndex()->notFilterable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::decimal('quantity', 10, 2, 0.01, 1000000)->required(),
            Field::decimal('unit_price', 10, 2, 0, 1000000),
            Field::computed('total_amount', 'decimal')->hideOnShow(),
            Field::enum('status', MilkSaleStatus::class)->hideOnForm(),
            Field::text('payment_status', 20)->hideOnForm()->hideOnIndex()->hideOnShow(),
            Field::computed('payment_state')->hideOnShow(),
            Field::computed('review')->hideOnShow(),
            Field::decimal('amount_paid', 10, 2)->hideOnForm(),
            Field::computed('outstanding', 'decimal')->hideOnShow(),
            Field::relation('milk_production_id', 'milkProduction', MilkProduction::class, 'production_date')->hideOnIndex()->notFilterable(),
            Field::relation('animal_id', 'animal', Animal::class, 'tag_number')->hideOnIndex()->hideOnForm()->notFilterable(), // milk is sold per delivery, not per animal; the column is kept for existing data
            Field::relation('mcc_gate_delivery_id', 'mccGateDelivery', MccGateDelivery::class, 'arrived_at')->hideOnIndex()->notFilterable()->immutable(),
            Field::relation('mcc_manifest_line_id', 'mccManifestLine', MccManifestLine::class, 'container_id')->hideOnIndex()->notFilterable()->immutable(),
            Field::textarea('notes'),
        ];
    }

    public function customizeQuery(Builder $query): Builder
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $total = MilkSale::TOTAL_SQL;

        $query->select('milk_sales.*')->where('milk_sales.status', '!=', 'deleted')
            ->selectRaw("{$total} as total_amount")
            ->selectRaw("case when milk_sales.status = 'accepted' then {$total} - milk_sales.amount_paid end as outstanding")
            ->selectRaw("case when milk_sales.supplier_account_id = ? then 'sold' else 'bought' end as sale_direction", [$active])
            ->selectRaw("case when milk_sales.status <> 'accepted' then null when milk_sales.amount_paid >= {$total} then 'paid' when milk_sales.amount_paid > 0 then 'partial' else 'unpaid' end as payment_state")
            ->selectRaw(MilkSale::REVIEW_SQL.' as review')
            ->selectRaw('(select a.name from accounts a where a.id = case when milk_sales.supplier_account_id = ? then milk_sales.customer_account_id else milk_sales.supplier_account_id end) as counterparty', [$active]);

        if (request()->query('review') === '1') {
            $query->whereRaw('('.MilkSale::REVIEW_SQL.') is not null');
        }

        return match (request()->query('direction')) {
            'sold' => $query->where('milk_sales.supplier_account_id', $active),
            'bought' => $query->where('milk_sales.customer_account_id', $active),
            default => $query,
        };
    }

    public function title(Model $record): string
    {
        return ($record->sale_at?->format('Y-m-d') ?? '').' · '.($record->supplierAccount?->name ?? '—');
    }

    public function service(): DefaultResourceService
    {
        return app(MilkSaleService::class);
    }

    public function createLink(): ?array
    {
        return ['route' => 'milk-sales.new', 'ability' => 'create'];
    }

    public function indexLinks(): array
    {
        return Gate::allows('create', MilkSale::class) ? [['label' => __('dairy.sale_import.link'), 'route' => 'milk-sales.import', 'icon' => 'download']] : [];
    }

    public function createLabel(): string
    {
        return __('dairy.sale_new.button');
    }

    public function indexPartial(): ?string
    {
        return 'dairy.milk-sales-tabs';
    }

    public function indexData(): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $c = MilkSale::query()->where('status', '!=', 'deleted')->selectRaw('count(*) filter (where supplier_account_id = ?) as sold, count(*) filter (where customer_account_id = ?) as bought', [$active, $active])->first();

        $review = MilkSale::query()->where('status', '!=', 'deleted')->whereRaw('('.MilkSale::REVIEW_SQL.') is not null')->count();

        return ['sold' => (int) $c->sold, 'bought' => (int) $c->bought, 'direction' => request()->query('direction'), 'review' => $review, 'reviewing' => request()->query('review') === '1'];
    }

    public function showPartial(): ?string
    {
        return 'dairy.sale';
    }

    public function showData(Model $record): array
    {
        return [
            'total' => MilkSale::lineTotal($record->quantity, $record->unit_price),
            'outstanding' => bcsub(MilkSale::lineTotal($record->quantity, $record->unit_price), (string) $record->amount_paid, 2),
            'payments' => $record->payment_history ?? [],
            'methods' => MilkSaleService::METHODS,
            'transitions' => MilkSaleService::allowedTransitions($record),
        ];
    }
}
