<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\RelationshipStatus;
use App\Models\Account;
use App\Models\SupplierCustomer;
use App\Services\Dairy\Counterparties;
use App\Services\Dairy\SupplierCustomerService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class SupplierCustomerResource extends Resource
{
    public function model(): string
    {
        return SupplierCustomer::class;
    }

    public function slug(): string
    {
        return 'supplier-relationships';
    }

    public function module(): string
    {
        return 'suppliers';
    }

    public function actions(): array
    {
        // Relationships are deactivated, never deleted: the agreed price is part of the history.
        return ['edit'];
    }

    public function createLink(): ?array
    {
        return ['route' => 'supplier-relationships.start', 'ability' => 'create'];
    }

    public function createLabel(): string
    {
        return __('dairy.relationship.add_button');
    }

    public function fields(): array
    {
        return [
            // The list shows ONE account per row (the other party) and what it is to the active account.
            Field::computed('counterparty'),
            Field::computed('party_role'),
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->immutable()->hideOnIndex()->notFilterable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::relation('customer_account_id', 'customerAccount', Account::class)->required()->hideOnForm()->hideOnIndex()->notFilterable()->scopedBy(fn ($q) => Counterparties::scopeSelf($q)),
            Field::decimal('price_per_liter', 10, 2, 0, 1000000)->required(),
            Field::decimal('average_supply_quantity', 10, 2, 0, 1000000),
            Field::enum('relationship_status', RelationshipStatus::class)->required()->default(RelationshipStatus::Active),
            Field::computed('balance', 'decimal'),
        ];
    }

    /** Outstanding balance: accepted sales between the two accounts that are not fully paid. */
    public function customizeQuery(Builder $query): Builder
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        $query->select('suppliers_customers.*')
            ->selectRaw("case when suppliers_customers.customer_account_id = ? then 'supplier' else 'customer' end as party_role", [$active])
            ->selectRaw('(select a.name from accounts a where a.id = case when suppliers_customers.customer_account_id = ? then suppliers_customers.supplier_account_id else suppliers_customers.customer_account_id end) as counterparty', [$active])
            ->selectRaw("(select coalesce(sum(round(s.quantity * s.unit_price, 2) - s.amount_paid), 0) from milk_sales s where s.supplier_account_id = suppliers_customers.supplier_account_id and s.customer_account_id = suppliers_customers.customer_account_id and s.status = 'accepted') as balance");

        // Tabs: suppliers = accounts that supply us (we are the customer); customers = accounts we sell to.
        return match (request()->query('role')) {
            'supplier' => $query->where('suppliers_customers.customer_account_id', $active),
            'customer' => $query->where('suppliers_customers.supplier_account_id', $active),
            default => $query,
        };
    }

    public function indexLinks(): array
    {
        return Gate::allows('create', SupplierCustomer::class) ? [['label' => __('dairy.import.tab'), 'route' => 'supplier-relationships.import', 'icon' => 'download']] : [];
    }

    public function editRoute(): ?string
    {
        return 'supplier-relationships.details';
    }

    public function indexPartial(): ?string
    {
        return 'dairy.relationship-tabs-filter';
    }

    public function indexData(): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $counts = SupplierCustomer::query()->selectRaw('count(*) filter (where customer_account_id = ?) as suppliers, count(*) filter (where supplier_account_id = ?) as customers', [$active, $active])->first();

        return ['suppliers' => (int) $counts->suppliers, 'customers' => (int) $counts->customers, 'role' => request()->query('role')];
    }

    public function title($record): string
    {
        return ($record->supplierAccount?->name ?? '—').' → '.($record->customerAccount?->name ?? '—');
    }

    public function service(): DefaultResourceService
    {
        return app(SupplierCustomerService::class);
    }
}
