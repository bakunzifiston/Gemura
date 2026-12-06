<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\Charge;
use App\Models\ChargeSupplier;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\ChargeService;

class ChargeSupplierResource extends Resource
{
    public function model(): string
    {
        return ChargeSupplier::class;
    }

    public function slug(): string
    {
        return 'charge-suppliers';
    }

    public function module(): string
    {
        return 'payroll';
    }

    public function actions(): array
    {
        return ['create', 'delete'];
    }

    public function fields(): array
    {
        return [
            Field::relation('charge_id', 'charge', Charge::class)->required()->immutable(),
            Field::relation('supplier_account_id', 'supplierAccount', Account::class)->required()->scopedBy(fn ($q) => Counterparties::scopeSuppliers($q)),
        ];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    public function service(): DefaultResourceService
    {
        return app(ChargeService::class);
    }
}
