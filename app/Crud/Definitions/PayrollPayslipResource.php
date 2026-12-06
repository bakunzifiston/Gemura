<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\Loan;
use App\Models\PayrollPayslip;
use App\Models\PayrollRun;
use Illuminate\Database\Eloquent\Model;

class PayrollPayslipResource extends Resource
{
    public function model(): string
    {
        return PayrollPayslip::class;
    }

    public function slug(): string
    {
        return 'payslips';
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
        return ['period_end', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('supplier_account_id', 'supplierAccount', Account::class),
            Field::datetime('period_start'),
            Field::datetime('period_end'),
            Field::integer('milk_sales_count'),
            Field::decimal('gross_amount', 15, 2),
            Field::decimal('total_deductions', 15, 2),
            Field::decimal('net_amount', 15, 2),
            Field::choice('status', ['generated', 'paid']),
            Field::datetime('payment_date'),
            Field::relation('run_id', 'run', PayrollRun::class, 'run_name')->hideOnIndex(),
        ];
    }

    public function related(): array
    {
        return [[PayrollDeductionResource::class, 'payslip_id', 100]];
    }

    public function title(Model $record): string
    {
        return ($record->supplierAccount?->name ?? '—').' · '.$record->period_end?->format('Y-m-d');
    }

    public function showPartial(): ?string
    {
        return 'finance.payslip';
    }

    public function showData(Model $record): array
    {
        $lender = \app(ActiveAccountContext::class)->accountId();

        return [
            'loans' => Loan::query()->where('lender_account_id', $lender)->where('borrower_account_id', $record->supplier_account_id)->where('status', 'active')->get(['id', 'principal', 'amount_repaid', 'disbursement_date']),
            'sales' => \App\Models\InventorySale::query()->where('buyer_account_id', $record->supplier_account_id)->where('payment_status', '!=', 'paid')
                ->whereHas('product', fn ($q) => $q->withoutGlobalScopes()->where('account_id', $lender))->orderBy('sale_date')->get(['id', 'total_amount', 'amount_paid', 'sale_date']),
            'methods' => config('finance.payment_methods'),
        ];
    }
}
