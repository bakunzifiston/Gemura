<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\Loan;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\LoanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LoanResource extends Resource
{
    public function model(): string
    {
        return Loan::class;
    }

    public function slug(): string
    {
        return 'loans';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function actions(): array
    {
        // Loans are never deleted: they are repaid and closed.
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['disbursement_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::choice('borrower_type', config('finance.borrower_types'))->required(),
            Field::relation('borrower_account_id', 'borrowerAccount', Account::class)->scopedBy(fn ($q) => Counterparties::scopeReachable($q)),
            Field::text('borrower_name', 255)->hideOnIndex(),
            Field::relation('lender_account_id', 'lenderAccount', Account::class)->hideOnForm()->hideOnIndex(),
            Field::decimal('principal', 15, 2, 0.01, 9999999999999.99)->required(),
            Field::choice('currency', ['RWF'])->required()->default('RWF')->hideOnIndex(),
            Field::datetime('disbursement_date')->required(),
            Field::datetime('due_date'),
            Field::decimal('amount_repaid', 15, 2)->hideOnForm(),
            Field::computed('outstanding', 'decimal'),
            Field::choice('status', ['active', 'closed'])->hideOnForm(),
            Field::textarea('notes'),
        ];
    }

    public function customizeQuery(Builder $query): Builder
    {
        return $query->select('loans.*')->selectRaw('loans.principal - loans.amount_repaid as outstanding');
    }

    public function related(): array
    {
        return [[LoanRepaymentResource::class, 'loan_id', 20]];
    }

    public function title(Model $record): string
    {
        return ($record->borrowerAccount?->name ?? $record->borrower_name ?? '—').' · '.number_format((float) $record->principal, 2).' '.$record->currency;
    }

    public function service(): DefaultResourceService
    {
        return app(LoanService::class);
    }
}
