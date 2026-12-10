<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Models\InventorySale;
use App\Models\Loan;
use App\Models\PayrollPayslip;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Market\InventorySaleService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Paying a payslip and deducting loan repayments from it. Both run on the payslip row under lock, only
 * for the paying account, and keep gross - deductions = net true.
 */
class PayslipService
{
    public function __construct(private readonly AuditLogger $audit, private readonly LoanService $loans, private readonly InventorySaleService $inventorySales, private readonly PayrollPaymentSwitch $paymentSwitch, private readonly PayrollAuthority $authority) {}

    /**
     * Records that a payslip was paid (outside the application: no money moves here). Refused for everyone, accountants and system
     * administrators included, while the global payment switch is off.
     */
    public function pay(PayrollPayslip $payslip, ?string $date, User $user): PayrollPayslip
    {
        if (! $this->paymentSwitch->isEnabled()) {
            $this->audit->record('payroll.payment_refused', 'payroll_payslips', (string) $payslip->getKey(), $user, ['why' => 'payment_switch_off']);
            $this->fail('payslip', 'payroll_payments_disabled');
        }

        return DB::transaction(function () use ($payslip, $date, $user) {
            $payslip = $this->lockOwned($payslip);

            if ($payslip->status !== 'generated') {
                $this->fail('payslip', $payslip->status === 'paid' ? 'payslip_already_paid' : 'transition_not_allowed');
            }

            if (bccomp((string) $payslip->net_amount, '0', 2) <= 0) {
                $this->fail('payslip', 'nothing_to_pay');
            }

            $run = $payslip->loadMissing('run')->run;

            if ($run?->created_by === $user->getKey() && $this->authority->separationApplies((string) $run->account_id)) {
                $this->fail('payslip', 'payroll_separation_of_duties');
            }

            $when = Carbon::parse($date ?? now());

            if ($when->gt(now()->addMinutes(5))) {
                $this->fail('payment_date', 'date_in_future');
            }

            $payslip->forceFill(['status' => 'paid', 'payment_date' => $when, 'paid_by' => $user->getKey()])->save();
            $this->audit->record('payroll.payslip_paid', 'payroll_payslips', (string) $payslip->getKey(), $user, ['net' => $payslip->net_amount, 'supplier_account_id' => $payslip->supplier_account_id]);

            return $payslip;
        });
    }

    /**
     * Deducts (part of) a loan repayment from an unpaid payslip and records the repayment on the loan,
     * in the same transaction. The deduction can exceed neither the loan's outstanding amount nor the
     * payslip's net, and a loan is deducted at most once per payslip.
     */
    public function deductLoan(PayrollPayslip $payslip, string $loanId, string $amount, User $user): PayrollPayslip
    {
        return DB::transaction(function () use ($payslip, $loanId, $amount, $user) {
            $payslip = $this->lockOwned($payslip);

            if ($payslip->status !== 'generated') {
                $this->fail('amount', 'payslip_locked');
            }

            $loan = Loan::query()->find($loanId);
            $active = app(ActiveAccountContext::class)->requireAccountId();

            if ($loan === null || $loan->lender_account_id !== $active || $loan->borrower_account_id !== $payslip->supplier_account_id) {
                $this->fail('loan_id', 'loan_not_deductible');
            }

            if (DB::table('payroll_deductions')->where('payslip_id', $payslip->getKey())->where('loan_id', $loan->getKey())->exists()) {
                $this->fail('loan_id', 'loan_already_deducted');
            }

            $amount = bcadd($amount, '0', 2);

            if (bccomp($amount, '0', 2) <= 0) {
                $this->fail('amount', 'amount_invalid');
            }

            if (bccomp($amount, (string) $payslip->net_amount, 2) > 0) {
                $this->fail('amount', 'exceeds_net');
            }

            // Records the repayment (and checks the outstanding amount, status and locking of the loan).
            $this->loans->recordRepayment($loan, $amount, now()->toDateTimeString(), 'Payroll deduction', 'payroll', $user);

            DB::table('payroll_deductions')->insert([
                'id' => (string) Str::uuid(), 'payslip_id' => $payslip->getKey(), 'deduction_type' => 'loan_repayment', 'loan_id' => $loan->getKey(),
                'description' => 'Loan repayment', 'amount' => $amount, 'created_at' => now(),
            ]);

            $deductions = bcadd((string) $payslip->total_deductions, $amount, 2);
            $net = bcsub((string) $payslip->gross_amount, $deductions, 2);
            $payslip->forceFill(['total_deductions' => $deductions, 'net_amount' => $net])->save();

            DB::table('payroll_runs')->where('id', $payslip->run_id)->decrement('total_amount', $amount, ['updated_at' => now()]);

            $this->audit->record('payroll.loan_deducted', 'payroll_payslips', (string) $payslip->getKey(), $user, ['loan_id' => $loan->getKey(), 'amount' => $amount, 'net_after' => $net]);

            return $payslip;
        });
    }

    /**
     * Deducts (part of) what the supplier still owes the paying account for an inventory sale. The payment is
     * recorded on the sale in the same transaction; it can exceed neither the outstanding amount nor the net,
     * and a sale is deducted at most once per payslip.
     */
    public function deductInventorySale(PayrollPayslip $payslip, string $saleId, string $amount, User $user): PayrollPayslip
    {
        return DB::transaction(function () use ($payslip, $saleId, $amount, $user) {
            $payslip = $this->lockOwned($payslip);

            if ($payslip->status !== 'generated') {
                $this->fail('amount', 'payslip_locked');
            }

            DB::table('inventory_sales')->where('id', $saleId)->lockForUpdate()->first();
            $sale = InventorySale::query()->with('product')->find($saleId);
            $active = app(ActiveAccountContext::class)->requireAccountId();

            if ($sale === null || $sale->product?->account_id !== $active || $sale->buyer_account_id !== $payslip->supplier_account_id) {
                $this->fail('inventory_sale_id', 'sale_not_deductible');
            }

            if (DB::table('payroll_deductions')->where('payslip_id', $payslip->getKey())->where('inventory_sale_id', $sale->getKey())->exists()) {
                $this->fail('inventory_sale_id', 'sale_already_deducted');
            }

            $amount = bcadd($amount, '0', 2);

            if (bccomp($amount, '0', 2) <= 0) {
                $this->fail('amount', 'amount_invalid');
            }

            if (bccomp($amount, (string) $payslip->net_amount, 2) > 0) {
                $this->fail('amount', 'exceeds_net');
            }

            $this->inventorySales->applyPayment($sale, $amount, $user, 'inventory-sales.payroll_deducted');

            DB::table('payroll_deductions')->insert([
                'id' => (string) Str::uuid(), 'payslip_id' => $payslip->getKey(), 'deduction_type' => 'inventory_debt', 'inventory_sale_id' => $sale->getKey(),
                'description' => 'Inventory debt', 'amount' => $amount, 'created_at' => now(),
            ]);

            $deductions = bcadd((string) $payslip->total_deductions, $amount, 2);
            $net = bcsub((string) $payslip->gross_amount, $deductions, 2);
            $payslip->forceFill(['total_deductions' => $deductions, 'net_amount' => $net])->save();

            DB::table('payroll_runs')->where('id', $payslip->run_id)->decrement('total_amount', $amount, ['updated_at' => now()]);

            $this->audit->record('payroll.inventory_deducted', 'payroll_payslips', (string) $payslip->getKey(), $user, ['inventory_sale_id' => $sale->getKey(), 'amount' => $amount, 'net_after' => $net]);

            return $payslip;
        });
    }

    /** Locks the payslip and makes sure it belongs to a run of the ACTIVE (paying) account. */
    private function lockOwned(PayrollPayslip $payslip): PayrollPayslip
    {
        DB::table('payroll_payslips')->where('id', $payslip->getKey())->lockForUpdate()->first();
        $payslip = PayrollPayslip::query()->with('run')->findOrFail($payslip->getKey());

        if ($payslip->run->account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
            $this->fail('payslip', 'owner_only');
        }

        return $payslip;
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
