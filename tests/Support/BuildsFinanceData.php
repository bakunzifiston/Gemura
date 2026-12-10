<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\Finance\PayrollPaymentSwitch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait BuildsFinanceData
{
    /** Turns the global payroll payment switch on (server setting plus the audited platform switch), as a platform administrator would. */
    protected function enablePayrollPayments(): void
    {
        config(['finance.payroll_payments_enabled' => true]);
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(), 'entity_type' => 'payroll_payments_switch', 'entity_id' => 'payroll_payments',
            'action' => PayrollPaymentSwitch::ACTION, 'changes' => json_encode(['from' => 'disabled', 'to' => 'enabled', 'reason' => 'test']), 'created_at' => now(),
        ]);
    }

    use BuildsDairyData;

    /** @return array<string, ChartOfAccount> */
    protected function chart(): array
    {
        return $this->unscoped(function () {
            $make = fn (string $code, string $name, string $type, bool $active = true, ?string $parent = null) => ChartOfAccount::create(['code' => $code, 'name' => $name, 'account_type' => $type, 'is_active' => $active, 'parent_id' => $parent]);

            return [
                'cash' => $make('1000', 'Cash', 'Asset'), 'bank' => $make('1010', 'Bank', 'Asset'), 'payable' => $make('2000', 'Payables', 'Liability'),
                'equity' => $make('3000', 'Capital', 'Equity'), 'sales' => $make('4000', 'Milk sales', 'Revenue'), 'feed' => $make('5000', 'Feed', 'Expense'),
                'closed' => $make('9999', 'Closed account', 'Expense', false),
            ];
        });
    }

    /** @return array{0: Account, 1: User} */
    protected function ledgerParty(string $name = 'Books Ltd', array $extra = []): array
    {
        $account = $this->makeAccount(['name' => $name]);

        return [$account, $this->memberOf($account, array_merge(['accounting.manage', 'accounting.reverse', 'accounting.export', 'farms.manage'], $extra), 'accountant-'.strtolower(substr($name, 0, 4)))];
    }

    /** @param  list<array{0: string, 1: string, 2: string}>  $lines  [chart id, debit, credit] */
    protected function journalPayload(array $lines, array $extra = []): array
    {
        return array_merge([
            'transaction_date' => now()->subDay()->format('Y-m-d'), 'description' => 'Test posting',
            'lines' => array_map(fn ($l) => ['account_id' => $l[0], 'debit' => $l[1], 'credit' => $l[2]], $lines),
        ], $extra);
    }
}
