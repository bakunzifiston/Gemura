<?php

namespace App\Services\Reports;

use App\Authorization\ActiveAccountContext;
use App\Models\ChartOfAccount;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Models\Order;
use App\Models\PayrollRun;
use App\Models\Product;
use App\Services\Finance\LedgerService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Read-only reports of the ACTIVE account. Every query goes through a scoped model (or the scoped ledger read
 * model), so no other account's records can be summed. Money is bcmath strings.
 *
 * A report is: ['columns' => list<array{key, format}>, 'rows' => list<array>, 'totals' => ?array, 'notes' => list<string>].
 * Formats: text | money | qty | int.
 */
class ReportService
{
    public function __construct(private readonly LedgerService $ledger) {}

    public function incomeStatement(?Carbon $from, ?Carbon $to): array
    {
        $tb = $this->ledger->trialBalance($from, $to);
        $rows = [];
        $revenue = '0.00';
        $expense = '0.00';

        foreach ($tb['rows'] as $r) {
            if ($r->account_type === 'Revenue') {
                $amount = bcsub((string) $r->credit, (string) $r->debit, 2);
                $revenue = bcadd($revenue, $amount, 2);
                $rows[] = ['section' => 'revenue', 'code' => $r->code, 'name' => $r->name, 'amount' => $amount];
            }
        }

        foreach ($tb['rows'] as $r) {
            if ($r->account_type === 'Expense') {
                $amount = bcsub((string) $r->debit, (string) $r->credit, 2);
                $expense = bcadd($expense, $amount, 2);
                $rows[] = ['section' => 'expense', 'code' => $r->code, 'name' => $r->name, 'amount' => $amount];
            }
        }

        return [
            'columns' => [['key' => 'section', 'format' => 'text'], ['key' => 'code', 'format' => 'text'], ['key' => 'name', 'format' => 'text'], ['key' => 'amount', 'format' => 'money']],
            'rows' => $rows,
            'totals' => ['name' => 'total_revenue', 'amount' => $revenue, 'extra' => [['name' => 'total_expense', 'amount' => $expense], ['name' => 'net_income', 'amount' => bcsub($revenue, $expense, 2)]]],
            'notes' => $this->ownershipNotes($tb['unverified']),
        ];
    }

    /**
     * @param  array{count: int, amount: string}  $unverified
     * @return list<string>
     */
    private function ownershipNotes(array $unverified): array
    {
        return $unverified['count'] > 0 ? ['ownership_unverified'] : [];
    }

    public function balanceSheet(?Carbon $asOf): array
    {
        $tb = $this->ledger->trialBalance(null, $asOf);
        $sections = ['Asset' => ['assets', '0.00'], 'Liability' => ['liabilities', '0.00'], 'Equity' => ['equity', '0.00']];
        $rows = [];
        $earnings = '0.00';

        foreach ($tb['rows'] as $r) {
            $net = bcsub((string) $r->debit, (string) $r->credit, 2);

            if (isset($sections[$r->account_type])) {
                $amount = $r->account_type === 'Asset' ? $net : bcmul($net, '-1', 2);
                $sections[$r->account_type][1] = bcadd($sections[$r->account_type][1], $amount, 2);
                $rows[] = ['section' => $sections[$r->account_type][0], 'code' => $r->code, 'name' => $r->name, 'amount' => $amount];
            } else {
                $earnings = bcsub($earnings, $net, 2); // revenue (credit) raises, expense (debit) lowers
            }
        }

        $rows[] = ['section' => 'equity', 'code' => '', 'name' => 'current_earnings', 'amount' => $earnings];
        $assets = $sections['Asset'][1];
        $funding = bcadd(bcadd($sections['Liability'][1], $sections['Equity'][1], 2), $earnings, 2);

        return [
            'columns' => [['key' => 'section', 'format' => 'text'], ['key' => 'code', 'format' => 'text'], ['key' => 'name', 'format' => 'text'], ['key' => 'amount', 'format' => 'money']],
            'rows' => $rows,
            'totals' => ['name' => 'total_assets', 'amount' => $assets, 'extra' => [['name' => 'total_liabilities_equity', 'amount' => $funding]]],
            'notes' => [...(bccomp($assets, $funding, 2) === 0 ? [] : ['unbalanced']), ...$this->ownershipNotes($tb['unverified'])],
        ];
    }

    /**
     * Movements of the asset accounts the user designates as cash/bank accounts. The chart carries no cash flag and
     * no operating/investing/financing tag, so an indirect cash-flow statement cannot be derived honestly (U38).
     *
     * @param  list<string>  $accountIds
     */
    public function cashMovements(?Carbon $from, ?Carbon $to, array $accountIds): array
    {
        $accounts = ChartOfAccount::query()->whereIn('id', $accountIds)->where('account_type', 'Asset')->orderBy('code')->get();

        if ($accountIds === [] || $accounts->count() !== count(array_unique($accountIds))) {
            throw ValidationException::withMessages(['accounts' => __('resources.errors.cash_accounts_invalid')]);
        }

        $rows = [];
        $tot = ['opening' => '0.00', 'inflows' => '0.00', 'outflows' => '0.00', 'closing' => '0.00'];

        foreach ($accounts as $account) {
            $a = $this->ledger->accountActivity($account, $from, $to);
            $in = $a['entries']->reduce(fn ($c, $e) => bcadd($c, (string) $e->debit_amount, 2), '0.00');
            $out = $a['entries']->reduce(fn ($c, $e) => bcadd($c, (string) $e->credit_amount, 2), '0.00');
            $rows[] = ['code' => $account->code, 'name' => $account->name, 'opening' => $a['opening'], 'inflows' => $in, 'outflows' => $out, 'closing' => $a['closing']];

            foreach (['opening' => $a['opening'], 'inflows' => $in, 'outflows' => $out, 'closing' => $a['closing']] as $k => $v) {
                $tot[$k] = bcadd($tot[$k], $v, 2);
            }
        }

        return [
            'columns' => [['key' => 'code', 'format' => 'text'], ['key' => 'name', 'format' => 'text'], ['key' => 'opening', 'format' => 'money'], ['key' => 'inflows', 'format' => 'money'], ['key' => 'outflows', 'format' => 'money'], ['key' => 'closing', 'format' => 'money']],
            'rows' => $rows,
            'totals' => ['name' => 'totals'] + $tot,
            'notes' => ['cash_note'],
        ];
    }

    public function milkProduction(?Carbon $from, ?Carbon $to): array
    {
        $rows = MilkProduction::query()
            ->when($from, fn ($q) => $q->where('production_date', '>=', $from->toDateString()))->when($to, fn ($q) => $q->where('production_date', '<=', $to->toDateString()))
            ->selectRaw("to_char(production_date, 'YYYY-MM') as month, count(*) as records, coalesce(sum(quantity_litres), 0) as litres")->groupBy('month')->orderBy('month')->get()
            ->map(fn ($r) => ['month' => $r->month, 'records' => (int) $r->records, 'litres' => bcadd((string) $r->litres, '0', 2)])->all();

        return [
            'columns' => [['key' => 'month', 'format' => 'text'], ['key' => 'records', 'format' => 'int'], ['key' => 'litres', 'format' => 'qty']],
            'rows' => $rows,
            'totals' => ['month' => 'totals', 'records' => array_sum(array_column($rows, 'records')), 'litres' => array_reduce($rows, fn ($c, $r) => bcadd($c, $r['litres'], 2), '0.00')],
            'notes' => [],
        ];
    }

    /** Accepted milk sales by month, split into what the account sold and what it bought. */
    public function milkSales(?Carbon $from, ?Carbon $to): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        $rows = MilkSale::query()->where('status', 'accepted')
            ->when($from, fn ($q) => $q->where('sale_at', '>=', $from))->when($to, fn ($q) => $q->where('sale_at', '<=', $to))
            ->selectRaw("to_char(sale_at, 'YYYY-MM') as month, case when supplier_account_id = ? then 'sold' else 'bought' end as direction, count(*) as sales, sum(quantity) as litres, sum(round(quantity * unit_price, 2)) as amount, sum(amount_paid) as paid", [$active])
            ->groupBy('month', 'direction')->orderBy('month')->orderBy('direction')->get()
            ->map(fn ($r) => ['month' => $r->month, 'direction' => $r->direction, 'sales' => (int) $r->sales, 'litres' => bcadd((string) $r->litres, '0', 2), 'amount' => bcadd((string) $r->amount, '0', 2), 'paid' => bcadd((string) $r->paid, '0', 2), 'outstanding' => bcsub(bcadd((string) $r->amount, '0', 2), bcadd((string) $r->paid, '0', 2), 2)])->all();

        return [
            'columns' => [['key' => 'month', 'format' => 'text'], ['key' => 'direction', 'format' => 'text'], ['key' => 'sales', 'format' => 'int'], ['key' => 'litres', 'format' => 'qty'], ['key' => 'amount', 'format' => 'money'], ['key' => 'paid', 'format' => 'money'], ['key' => 'outstanding', 'format' => 'money']],
            'rows' => $rows,
            'totals' => null,
            'notes' => [],
        ];
    }

    public function payrollSummary(?Carbon $from, ?Carbon $to): array
    {
        $rows = PayrollRun::query()
            ->leftJoin('payroll_payslips as p', 'p.run_id', '=', 'payroll_runs.id')
            ->when($from, fn ($q) => $q->where('payroll_runs.period_end', '>=', $from->toDateString()))->when($to, fn ($q) => $q->where('payroll_runs.period_start', '<=', $to->toDateString()))
            ->groupBy('payroll_runs.id', 'payroll_runs.period_start', 'payroll_runs.period_end', 'payroll_runs.status')->orderBy('payroll_runs.period_start')
            ->selectRaw('payroll_runs.period_start, payroll_runs.period_end, payroll_runs.status, count(p.id) as suppliers, coalesce(sum(p.gross_amount),0) as gross, coalesce(sum(p.total_deductions),0) as deductions, coalesce(sum(p.net_amount),0) as net')->get()
            ->map(fn ($r) => ['period' => substr((string) $r->period_start, 0, 10).' – '.substr((string) $r->period_end, 0, 10), 'status' => $r->status, 'suppliers' => (int) $r->suppliers, 'gross' => bcadd((string) $r->gross, '0', 2), 'deductions' => bcadd((string) $r->deductions, '0', 2), 'net' => bcadd((string) $r->net, '0', 2)])->all();
        $sum = fn (string $k) => array_reduce($rows, fn ($c, $r) => bcadd($c, $r[$k], 2), '0.00');

        return [
            'columns' => [['key' => 'period', 'format' => 'text'], ['key' => 'status', 'format' => 'text'], ['key' => 'suppliers', 'format' => 'int'], ['key' => 'gross', 'format' => 'money'], ['key' => 'deductions', 'format' => 'money'], ['key' => 'net', 'format' => 'money']],
            'rows' => $rows,
            'totals' => ['period' => 'totals', 'suppliers' => array_sum(array_column($rows, 'suppliers')), 'gross' => $sum('gross'), 'deductions' => $sum('deductions'), 'net' => $sum('net')],
            'notes' => [],
        ];
    }

    /** Stock valued at SELLING price (no cost price exists in the schema). */
    public function inventoryValuation(): array
    {
        $rows = Product::query()->orderBy('name')->orderBy('id')->get(['name', 'stock_quantity', 'min_stock_level', 'price'])
            ->map(fn ($p) => ['name' => $p->name, 'stock' => (int) $p->stock_quantity, 'min_stock' => $p->min_stock_level, 'price' => bcadd((string) $p->price, '0', 2), 'value' => bcmul((string) $p->stock_quantity, (string) $p->price, 2), 'low' => $p->min_stock_level !== null && $p->stock_quantity <= $p->min_stock_level ? 'yes' : ''])->all();

        return [
            'columns' => [['key' => 'name', 'format' => 'text'], ['key' => 'stock', 'format' => 'int'], ['key' => 'min_stock', 'format' => 'int'], ['key' => 'price', 'format' => 'money'], ['key' => 'value', 'format' => 'money'], ['key' => 'low', 'format' => 'text']],
            'rows' => $rows,
            'totals' => ['name' => 'totals', 'stock' => array_sum(array_column($rows, 'stock')), 'value' => array_reduce($rows, fn ($c, $r) => bcadd($c, $r['value'], 2), '0.00')],
            'notes' => ['valuation_note'],
        ];
    }

    public function ordersSummary(?Carbon $from, ?Carbon $to): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        $rows = Order::query()->when($from, fn ($q) => $q->where('created_at', '>=', $from))->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->selectRaw("case when account_id = ? then 'purchases' else 'sales' end as direction, status, count(*) as orders, coalesce(sum(total_amount),0) as amount", [$active])
            ->groupBy('direction', 'status')->orderBy('direction')->orderBy('status')->get()
            ->map(fn ($r) => ['direction' => $r->direction, 'status' => $r->status->value ?? (string) $r->status, 'orders' => (int) $r->orders, 'amount' => bcadd((string) $r->amount, '0', 2)])->all();

        return [
            'columns' => [['key' => 'direction', 'format' => 'text'], ['key' => 'status', 'format' => 'text'], ['key' => 'orders', 'format' => 'int'], ['key' => 'amount', 'format' => 'money']],
            'rows' => $rows,
            'totals' => null,
            'notes' => [],
        ];
    }

    /** Cash-account candidates for the cash movement report. */
    public function assetAccounts()
    {
        return ChartOfAccount::query()->where('account_type', 'Asset')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
    }

    public function asDate(?string $v, bool $endOfDay): ?Carbon
    {
        return $v === null ? null : ($endOfDay ? Carbon::parse($v)->endOfDay() : Carbon::parse($v)->startOfDay());
    }
}
