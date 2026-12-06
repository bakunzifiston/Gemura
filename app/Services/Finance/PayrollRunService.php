<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Enums\MilkSaleStatus;
use App\Models\Charge;
use App\Models\ChargeApplication;
use App\Models\MilkSale;
use App\Models\PayrollPayslip;
use App\Models\PayrollRun;
use App\Models\PayrollSupplier;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Generates a payroll run for the active account (the buyer):
 *
 *   gross  = sum over the supplier's ACCEPTED sales to this account in the period of quantity x unit price
 *   deductions = applicable charges (see applicableCharges), never more than the gross
 *   net    = gross - deductions                       (an invariant of every payslip)
 *
 * A supplier cannot be paid twice for the same milk: a run is refused if any of its suppliers already has
 * a payslip from this account whose period overlaps. All of it happens in one transaction.
 */
class PayrollRunService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{run_name?: ?string, period_start: string, period_end: string, payment_terms_days: int|string, period_id?: ?string}  $input
     *
     * @throws ValidationException
     */
    public function generate(array $input, User $user): PayrollRun
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $start = Carbon::parse($input['period_start'])->startOfDay();
        $end = Carbon::parse($input['period_end'])->endOfDay();

        if ($end->lt($start)) {
            $this->fail('period_end', 'end_before_start');
        }

        if ($end->gt(now()->endOfDay())) {
            $this->fail('period_end', 'date_in_future');
        }

        if ($start->diffInDays($end) > 366) {
            $this->fail('period_end', 'period_too_long');
        }

        return DB::transaction(function () use ($input, $user, $active, $start, $end) {
            // One run at a time per paying account.
            DB::table('accounts')->where('id', $active)->lockForUpdate()->first();

            $gross = $this->grossBySupplier($active, $start, $end);

            if ($gross->isEmpty()) {
                $this->fail('period_start', 'nothing_to_pay');
            }

            $overlap = DB::table('payroll_payslips as p')->join('payroll_runs as r', 'r.id', '=', 'p.run_id')
                ->where('r.account_id', $active)->whereIn('p.supplier_account_id', $gross->keys())
                ->where('p.period_start', '<=', $end)->where('p.period_end', '>=', $start)->count();

            if ($overlap > 0) {
                $this->fail('period_start', 'payroll_overlap');
            }

            $run = (new PayrollRun)->forceFill([
                'run_name' => $input['run_name'] ?? null ?: 'Payroll '.$start->format('Y-m-d').' – '.$end->format('Y-m-d'),
                'run_date' => now(),
                'period_start' => $start,
                'period_end' => $end,
                'period_id' => $input['period_id'] ?? null,
                'payment_terms_days' => (int) $input['payment_terms_days'],
                'status' => 'completed',
                'total_amount' => '0.00',
                'created_by' => $user->getKey(),
            ]);
            $run->save();

            $charges = $this->activeCharges($active, $start, $end);
            $total = '0.00';

            foreach ($gross->sortKeys() as $supplierId => $sales) {
                $payslip = $this->createPayslip($run, $supplierId, $sales, $charges, $start, $end);
                $total = bcadd($total, (string) $payslip->net_amount, 2);
            }

            $run->forceFill(['total_amount' => $total])->save();
            $this->audit->record('payroll.run_generated', 'payroll_runs', (string) $run->getKey(), $user, [
                'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(), 'payslips' => $gross->count(), 'total' => $total,
            ]);

            return $run;
        });
    }

    /** @return Collection<string, array{gross: string, count: int}> supplier id => totals */
    private function grossBySupplier(string $active, Carbon $start, Carbon $end): Collection
    {
        $out = [];

        $sales = MilkSale::query()->where('customer_account_id', $active)->where('status', MilkSaleStatus::Accepted->value)
            ->whereBetween('sale_at', [$start, $end])->get(['supplier_account_id', 'quantity', 'unit_price']);

        foreach ($sales as $sale) {
            $line = bcmul((string) $sale->quantity, (string) $sale->unit_price, 2);
            $out[$sale->supplier_account_id] ??= ['gross' => '0.00', 'count' => 0];
            $out[$sale->supplier_account_id]['gross'] = bcadd($out[$sale->supplier_account_id]['gross'], $line, 2);
            $out[$sale->supplier_account_id]['count']++;
        }

        return collect($out)->filter(fn ($t) => bccomp($t['gross'], '0', 2) > 0);
    }

    /** @return Collection<int, Charge> */
    private function activeCharges(string $active, Carbon $start, Carbon $end): Collection
    {
        return Charge::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', $end))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $start))
            ->orderBy('created_at')->orderBy('id')->get();
    }

    /**
     * @param  array{gross: string, count: int}  $totals
     * @param  Collection<int, Charge>  $charges
     */
    private function createPayslip(PayrollRun $run, string $supplierId, array $totals, Collection $charges, Carbon $start, Carbon $end): PayrollPayslip
    {
        $payslip = (new PayrollPayslip)->forceFill([
            'run_id' => $run->getKey(),
            'supplier_account_id' => $supplierId,
            'payroll_supplier_id' => PayrollSupplier::query()->where('supplier_account_id', $supplierId)->value('id'),
            'period_start' => $start,
            'period_end' => $end,
            'milk_sales_count' => $totals['count'],
            'gross_amount' => $totals['gross'],
            'total_deductions' => '0.00',
            'net_amount' => $totals['gross'],
            'status' => 'generated',
        ]);
        $payslip->save();

        $remaining = $totals['gross'];
        $deducted = '0.00';

        foreach ($charges as $charge) {
            if (! $this->applies($charge, $supplierId, $end)) {
                continue;
            }

            $wanted = $charge->amount_type === 'percentage' ? Money::percent($totals['gross'], (string) $charge->amount) : bcadd((string) $charge->amount, '0', 2);
            $amount = Money::min($wanted, $remaining);

            if (bccomp($amount, '0', 2) <= 0) {
                continue;
            }

            DB::table('payroll_deductions')->insert([
                'id' => (string) Str::uuid(), 'payslip_id' => $payslip->getKey(), 'deduction_type' => 'fee',
                'description' => $charge->name, 'amount' => $amount, 'charge_id' => $charge->getKey(), 'created_at' => now(),
            ]);

            if ($charge->kind === 'one_time') {
                (new ChargeApplication)->forceFill(['charge_id' => $charge->getKey(), 'supplier_account_id' => $supplierId, 'payslip_id' => $payslip->getKey(), 'amount' => $amount, 'applied_at' => now()])->save();
            }

            $remaining = bcsub($remaining, $amount, 2);
            $deducted = bcadd($deducted, $amount, 2);
        }

        $payslip->forceFill(['total_deductions' => $deducted, 'net_amount' => bcsub($totals['gross'], $deducted, 2)])->save();

        return $payslip;
    }

    /**
     * A charge applies to a supplier when it targets them (all suppliers or listed) and has not
     * been used up: one-time charges once ever, monthly charges once per calendar month, per-payroll
     * charges in every run.
     */
    private function applies(Charge $charge, string $supplierId, Carbon $periodEnd): bool
    {
        if (! $charge->apply_to_all_suppliers
            && ! DB::table('charge_suppliers')->where('charge_id', $charge->getKey())->where('supplier_account_id', $supplierId)->exists()) {
            return false;
        }

        if ($charge->kind === 'one_time') {
            return ! DB::table('charge_applications')->where('charge_id', $charge->getKey())->where('supplier_account_id', $supplierId)->exists();
        }

        if ($charge->recurrence === 'monthly') {
            return ! DB::table('payroll_deductions as d')->join('payroll_payslips as p', 'p.id', '=', 'd.payslip_id')
                ->where('d.charge_id', $charge->getKey())->where('p.supplier_account_id', $supplierId)
                ->whereRaw("date_trunc('month', p.period_end) = date_trunc('month', ?::timestamp)", [$periodEnd->toDateTimeString()])->exists();
        }

        return true;
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
