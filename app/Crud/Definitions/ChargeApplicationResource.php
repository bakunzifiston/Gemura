<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\Charge;
use App\Models\ChargeApplication;
use App\Models\PayrollPayslip;

class ChargeApplicationResource extends Resource
{
    public function model(): string
    {
        return ChargeApplication::class;
    }

    public function slug(): string
    {
        return 'charge-applications';
    }

    public function module(): string
    {
        return 'payroll';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['applied_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('charge_id', 'charge', Charge::class),
            Field::relation('supplier_account_id', 'supplierAccount', Account::class),
            Field::decimal('amount', 10, 2),
            Field::datetime('applied_at'),
            Field::relation('payslip_id', 'payslip', PayrollPayslip::class, 'period_end')->hideOnIndex(),
        ];
    }
}
