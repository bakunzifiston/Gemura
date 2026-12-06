<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\LoanService;

class LoanRepaymentResource extends Resource
{
    public function model(): string
    {
        return LoanRepayment::class;
    }

    public function slug(): string
    {
        return 'loan-repayments';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function actions(): array
    {
        // A repayment is a posted payment: it is recorded, never edited or deleted.
        return ['create'];
    }

    public function orderBy(): array
    {
        return ['repayment_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('loan_id', 'loan', Loan::class, 'principal')->required()->immutable(),
            Field::decimal('amount', 15, 2, 0.01, 9999999999999.99)->required(),
            Field::datetime('repayment_date')->required(),
            Field::choice('source', ['direct', 'payroll'])->hideOnForm(),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(LoanService::class);
    }
}
