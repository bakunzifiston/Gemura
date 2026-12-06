<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\PayrollSupplier;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\PayrollSupplierService;

class PayrollSupplierResource extends Resource
{
    public function model(): string
    {
        return PayrollSupplier::class;
    }

    public function slug(): string
    {
        return 'payroll-suppliers';
    }

    public function module(): string
    {
        return 'payroll';
    }

    public function actions(): array
    {
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->immutable()->scopedBy(fn ($q) => Counterparties::scopeSuppliers($q)),
            Field::integer('payment_terms_days', 0, 365)->required()->default(15),
            Field::boolean('is_active')->default(true),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(PayrollSupplierService::class);
    }
}
