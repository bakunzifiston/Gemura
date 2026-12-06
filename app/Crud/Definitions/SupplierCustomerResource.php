<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\RelationshipStatus;
use App\Models\Account;
use App\Models\SupplierCustomer;
use App\Services\Dairy\Counterparties;
use App\Services\Dairy\SupplierCustomerService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Builder;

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
        return ['create', 'edit'];
    }

    public function fields(): array
    {
        return [
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->immutable()->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::relation('customer_account_id', 'customerAccount', Account::class)->required()->hideOnForm()->scopedBy(fn ($q) => Counterparties::scopeSelf($q)),
            Field::decimal('price_per_liter', 10, 2, 0, 1000000)->required(),
            Field::decimal('average_supply_quantity', 10, 2, 0, 1000000),
            Field::enum('relationship_status', RelationshipStatus::class)->required()->default(RelationshipStatus::Active),
            Field::computed('balance', 'decimal'),
        ];
    }

    /** Outstanding balance: accepted sales between the two accounts that are not fully paid. */
    public function customizeQuery(Builder $query): Builder
    {
        return $query->select('suppliers_customers.*')->selectRaw(
            "(select coalesce(sum(s.quantity * s.unit_price - s.amount_paid), 0) from milk_sales s where s.supplier_account_id = suppliers_customers.supplier_account_id and s.customer_account_id = suppliers_customers.customer_account_id and s.status = 'accepted') as balance"
        );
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
