<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Charge;
use App\Models\Loan;
use App\Models\PayrollDeduction;

class PayrollDeductionResource extends Resource
{
    public function model(): string
    {
        return PayrollDeduction::class;
    }

    public function slug(): string
    {
        return 'payroll-deductions';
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
        return ['created_at', 'asc'];
    }

    public function fields(): array
    {
        return [
            Field::choice('deduction_type', ['fee', 'loan_repayment', 'inventory_debt']),
            Field::text('description', 500),
            Field::decimal('amount', 10, 2),
            Field::relation('charge_id', 'charge', Charge::class)->hideOnIndex(),
            Field::relation('loan_id', 'loan', Loan::class, 'principal')->hideOnIndex(),
        ];
    }
}
