<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionEntry;
use App\Models\ChartOfAccount;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Read model over posted entries of the ACTIVE account (the entry model is scoped through its
 * transaction, so no other account's postings can ever be summed).
 */
class LedgerService
{
    /**
     * @return array{rows: Collection<int, object>, debits: string, credits: string, balanced: bool}
     */
    public function trialBalance(?Carbon $from, ?Carbon $to): array
    {
        app(ActiveAccountContext::class)->requireAccountId();

        $rows = $this->base($from, $to)
            ->join('chart_of_accounts as c', 'c.id', '=', 'accounting_transaction_entries.account_id')
            ->groupBy('c.id', 'c.code', 'c.name', 'c.account_type')
            ->orderBy('c.code')
            ->selectRaw('c.id, c.code, c.name, c.account_type, coalesce(sum(accounting_transaction_entries.debit_amount), 0) as debit, coalesce(sum(accounting_transaction_entries.credit_amount), 0) as credit')
            ->get()
            ->map(function ($r) {
                $net = bcsub((string) $r->debit, (string) $r->credit, 2);
                $r->balance_debit = bccomp($net, '0', 2) > 0 ? $net : '0.00';
                $r->balance_credit = bccomp($net, '0', 2) < 0 ? ltrim($net, '-') : '0.00';

                return $r;
            });

        $debits = $rows->reduce(fn ($c, $r) => bcadd($c, $r->balance_debit, 2), '0.00');
        $credits = $rows->reduce(fn ($c, $r) => bcadd($c, $r->balance_credit, 2), '0.00');

        return ['rows' => $rows, 'debits' => $debits, 'credits' => $credits, 'balanced' => bccomp($debits, $credits, 2) === 0, 'unverified' => $this->unverifiedOwnership($from, $to)];
    }

    /**
     * Recovered transactions of the active account whose owner is only INFERRED (from the user who created them), so a report
     * built on them must not present itself as fully verified.
     *
     * @return array{count: int, amount: string}
     */
    public function unverifiedOwnership(?Carbon $from, ?Carbon $to): array
    {
        $row = AccountingTransaction::query()->whereIn('ownership_basis', AccountingTransaction::OWNERSHIP_INFERRED)
            ->when($from, fn ($q) => $q->where('transaction_date', '>=', $from))->when($to, fn ($q) => $q->where('transaction_date', '<=', $to))
            ->selectRaw('count(*) as n, coalesce(sum(total_amount), 0) as amount')->first();

        return ['count' => (int) $row->n, 'amount' => (string) $row->amount];
    }

    /**
     * Activity of one chart account with a running balance (debit-positive).
     *
     * @return array{entries: Collection<int, object>, opening: string, closing: string}
     */
    public function accountActivity(ChartOfAccount $account, ?Carbon $from, ?Carbon $to): array
    {
        $opening = '0.00';

        if ($from) {
            $before = $this->base(null, $from->copy()->subSecond())->where('accounting_transaction_entries.account_id', $account->getKey())
                ->selectRaw('coalesce(sum(debit_amount),0) as d, coalesce(sum(credit_amount),0) as c')->first();
            $opening = bcsub((string) $before->d, (string) $before->c, 2);
        }

        $running = $opening;
        $entries = $this->base($from, $to)->where('accounting_transaction_entries.account_id', $account->getKey())
            ->orderBy('t.transaction_date')->orderBy('t.id')->orderBy('accounting_transaction_entries.id')
            ->get(['t.transaction_date', 't.reference_number', 't.id as transaction_id', 'accounting_transaction_entries.description as line_description', 'accounting_transaction_entries.debit_amount', 'accounting_transaction_entries.credit_amount'])
            ->map(function ($e) use (&$running) {
                $running = bcadd($running, bcsub((string) $e->debit_amount, (string) $e->credit_amount, 2), 2);
                $e->running = $running;

                return $e;
            });

        return ['entries' => $entries, 'opening' => $opening, 'closing' => $running];
    }

    private function base(?Carbon $from, ?Carbon $to)
    {
        return AccountingTransactionEntry::query()
            ->join('accounting_transactions as t', 't.id', '=', 'accounting_transaction_entries.transaction_id')
            ->when($from, fn ($q) => $q->where('t.transaction_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('t.transaction_date', '<=', $to));
    }
}
