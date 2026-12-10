<?php

namespace Tests\Feature\Finance;

use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChargeApplication;
use App\Models\ChargeSupplier;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\MilkSale;
use App\Models\PayrollDeduction;
use App\Models\PayrollPayslip;
use App\Models\PayrollRun;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private array $w;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePayrollPayments();
        [$mcc, $mccUser] = $this->dairyParty('Pay MCC', ['payroll.manage', 'payroll.approve', 'payroll.export', 'loans.manage', 'view_sales', 'view_suppliers']);
        [$f1, $f1User] = $this->dairyParty('Farmer One', ['payroll.view', 'view_sales']);
        [$f2, $f2User] = $this->dairyParty('Farmer Two', ['payroll.view', 'view_sales']);
        [$other, $otherUser] = $this->dairyParty('Other MCC', ['payroll.manage', 'payroll.approve', 'loans.manage']);
        $this->relate($mcc, $f1);
        $this->relate($mcc, $f2);
        $this->relate($other, $f2); // f2 also supplies another buyer
        $this->w = compact('mcc', 'mccUser', 'f1', 'f1User', 'f2', 'f2User', 'other', 'otherUser');
    }

    private function sale($supplier, string $qty, string $price, string $when = '-5 days', string $status = 'accepted', $customer = null)
    {
        return $this->saleBetween($supplier, $customer ?? $this->w['mcc'], $this->w['mccUser'], ['quantity' => $qty, 'unit_price' => $price, 'status' => $status, 'sale_at' => now()->modify($when)]);
    }

    private function generate(array $extra = [])
    {
        return $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/payroll-runs/generate', array_merge([
            'period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15,
        ], $extra));
    }

    private function payslip($supplier): PayrollPayslip
    {
        return $this->unscoped(fn () => PayrollPayslip::query()->where('supplier_account_id', $supplier->id)->latest('id')->firstOrFail());
    }

    private function charge(array $attrs): Charge
    {
        return $this->unscoped(fn () => Charge::create(array_merge([
            'customer_account_id' => $this->w['mcc']->id, 'name' => 'Membership fee', 'kind' => 'recurring', 'recurrence' => 'per_payroll',
            'amount_type' => 'fixed', 'amount' => '100.00', 'apply_to_all_suppliers' => true, 'is_active' => true,
        ], $attrs)));
    }

    private function assertInvariants(): void
    {
        $this->unscoped(function () {
            foreach (PayrollPayslip::query()->get() as $p) {
                $ded = (string) PayrollDeduction::query()->where('payslip_id', $p->id)->sum('amount');
                $this->assertSame(0, bccomp($ded, (string) $p->total_deductions, 2), 'total_deductions = sum(deductions)');
                $this->assertSame(0, bccomp(bcsub((string) $p->gross_amount, (string) $p->total_deductions, 2), (string) $p->net_amount, 2), 'gross - deductions = net');
                $this->assertGreaterThanOrEqual(0, bccomp((string) $p->net_amount, '0', 2));
            }

            foreach (PayrollRun::query()->get() as $r) {
                $this->assertSame(0, bccomp((string) PayrollPayslip::query()->where('run_id', $r->id)->sum('net_amount'), (string) $r->total_amount, 2), 'run total = sum(net)');
            }
        });
    }

    // ------------------------------------------------------------- generation

    public function test_a_run_pays_each_supplier_exactly_for_its_accepted_sales_in_the_period(): void
    {
        $this->sale($this->w['f1'], '10.5', '450.00');                               // 4725.00
        $this->sale($this->w['f1'], '3.33', '1.10', '-2 days');                      // 3.66 (3.663 -> exact product 3.663 -> 3.66)
        $this->sale($this->w['f2'], '100', '400.00');                                // 40000.00
        $this->sale($this->w['f1'], '99', '450', '-5 days', 'pending');              // not accepted
        $this->sale($this->w['f1'], '99', '450', '-5 days', 'rejected');
        $this->sale($this->w['f1'], '99', '450', '-5 days', 'cancelled');
        $this->sale($this->w['f1'], '99', '450', '-30 days');                        // before the period
        $this->sale($this->w['f2'], '99', '450', '-5 days', 'accepted', $this->w['other']); // sold to another buyer

        $this->generate()->assertSessionHasNoErrors();

        $run = $this->unscoped(fn () => PayrollRun::query()->sole());
        $p1 = $this->payslip($this->w['f1']);
        $p2 = $this->payslip($this->w['f2']);
        $this->assertSame(['4728.66', 2, 'generated', '0.00', '4728.66'], [$p1->gross_amount, $p1->milk_sales_count, $p1->status, $p1->total_deductions, $p1->net_amount]);
        $this->assertSame(['40000.00', 1], [$p2->gross_amount, $p2->milk_sales_count]);
        $this->assertSame(['44728.66', 'completed', 15, $this->w['mcc']->id], [$run->total_amount, $run->status, $run->payment_terms_days, $run->account_id]);
        $this->assertSame(1, AuditLog::query()->where('action', 'payroll.run_generated')->count());
        $this->assertInvariants();
    }

    public function test_run_input_validation_and_empty_periods(): void
    {
        $this->sale($this->w['f1'], '10', '100');

        $this->generate(['period_start' => 'junk'])->assertSessionHasErrors('period_start');
        $this->generate(['period_end' => now()->subDays(20)->format('Y-m-d')])->assertSessionHasErrors('period_end');
        $this->generate(['period_end' => now()->addDays(3)->format('Y-m-d')])->assertSessionHasErrors('period_end');
        $this->generate(['period_start' => now()->subYears(3)->format('Y-m-d')])->assertSessionHasErrors('period_end');
        $this->generate(['payment_terms_days' => -1])->assertSessionHasErrors('payment_terms_days');
        $this->generate(['payment_terms_days' => 400])->assertSessionHasErrors('payment_terms_days');
        $this->generate(['period_id' => (string) Str::uuid()])->assertSessionHasErrors('period_id');
        $this->generate(['period_start' => now()->subDays(100)->format('Y-m-d'), 'period_end' => now()->subDays(50)->format('Y-m-d')])->assertSessionHasErrors(['period_start' => __('resources.errors.nothing_to_pay')]);
        $this->assertSame(0, $this->unscoped(fn () => PayrollRun::query()->count()));
    }

    public function test_a_supplier_cannot_be_paid_twice_for_overlapping_periods(): void
    {
        $this->sale($this->w['f1'], '10', '100', '-8 days');
        $this->sale($this->w['f1'], '10', '100', '-2 days');
        $first = ['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDays(5)->format('Y-m-d')];

        $this->generate($first)->assertSessionHasNoErrors();
        $this->generate($first)->assertSessionHasErrors(['period_start' => __('resources.errors.payroll_overlap')]);
        $this->generate(['period_start' => now()->subDays(5)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d')])->assertSessionHasErrors(['period_start' => __('resources.errors.payroll_overlap')]); // shares one day
        $this->generate(['period_start' => now()->subDays(4)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d')])->assertSessionHasNoErrors();

        $this->assertSame(2, $this->unscoped(fn () => PayrollRun::query()->count()));
        $this->assertSame(2, $this->unscoped(fn () => PayrollPayslip::query()->count()));
        $this->assertInvariants();
    }

    public function test_the_overlap_guard_is_per_paying_account(): void
    {
        $this->sale($this->w['f2'], '10', '100');
        $this->sale($this->w['f2'], '5', '100', '-5 days', 'accepted', $this->w['other']);

        $this->generate()->assertSessionHasNoErrors();
        $this->inAccount($this->w['otherUser'], $this->w['other'])->post('/payroll-runs/generate', ['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        $this->assertSame(1000.0, (float) $this->payslipOf($this->w['mcc'], $this->w['f2'])->gross_amount);
        $this->assertSame(500.0, (float) $this->payslipOf($this->w['other'], $this->w['f2'])->gross_amount);
    }

    private function payslipOf($mcc, $supplier): PayrollPayslip
    {
        return $this->unscoped(fn () => PayrollPayslip::query()->whereHas('run', fn ($r) => $r->where('account_id', $mcc->id))->where('supplier_account_id', $supplier->id)->sole());
    }

    // ----------------------------------------------------------------- charges

    public function test_fixed_and_percentage_charges_are_deducted_with_exact_rounding_and_never_exceed_the_gross(): void
    {
        $this->sale($this->w['f1'], '1', '1000.05');                                         // gross 1000.05
        $this->charge(['name' => 'Fixed', 'amount' => '25.50']);
        $this->charge(['name' => 'Pct', 'amount_type' => 'percentage', 'amount' => '3']);     // 30.0015 -> 30.00
        $this->charge(['name' => 'Huge', 'amount' => '5000.00']);                              // capped by what is left

        $this->generate()->assertSessionHasNoErrors();

        $p = $this->payslip($this->w['f1']);
        $this->assertSame(['1000.05', '1000.05', '0.00'], [$p->gross_amount, $p->total_deductions, $p->net_amount]);
        $amounts = $this->unscoped(fn () => PayrollDeduction::query()->where('payslip_id', $p->id)->orderBy('created_at')->orderBy('description')->get()->pluck('amount', 'description')->all());
        $this->assertEquals(['Fixed' => '25.50', 'Pct' => '30.00', 'Huge' => '944.55'], $amounts);
        $this->assertInvariants();
    }

    public function test_percentage_rounds_half_up_to_the_cent(): void
    {
        $this->sale($this->w['f1'], '1', '333.33');
        $this->charge(['name' => 'Half', 'amount_type' => 'percentage', 'amount' => '1.5']); // 4.99995 -> 5.00

        $this->generate();

        $this->assertSame('5.00', $this->unscoped(fn () => PayrollDeduction::query()->sole()->amount));
        $this->assertSame('328.33', $this->payslip($this->w['f1'])->net_amount);
    }

    public function test_one_time_charges_apply_once_and_are_recorded(): void
    {
        $this->sale($this->w['f1'], '10', '100', '-8 days');
        $this->sale($this->w['f1'], '10', '100', '-2 days');
        $charge = $this->charge(['name' => 'Joining fee', 'kind' => 'one_time', 'recurrence' => null, 'amount' => '50.00']);

        $this->generate(['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDays(5)->format('Y-m-d')]);
        $this->generate(['period_start' => now()->subDays(4)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d')]);

        $this->assertSame(1, $this->unscoped(fn () => PayrollDeduction::query()->where('charge_id', $charge->id)->count()));
        $app = $this->unscoped(fn () => ChargeApplication::query()->sole());
        $this->assertSame([$charge->id, $this->w['f1']->id, '50.00'], [$app->charge_id, $app->supplier_account_id, $app->amount]);
        $this->assertInvariants();
    }

    public function test_monthly_charges_apply_once_per_calendar_month(): void
    {
        $month = now()->subMonths(2)->startOfMonth();
        foreach ([3, 20] as $day) {
            $this->unscoped(fn () => MilkSale::create(['supplier_account_id' => $this->w['f1']->id, 'customer_account_id' => $this->w['mcc']->id, 'quantity' => '10', 'unit_price' => '100', 'sale_at' => $month->copy()->addDays($day), 'recorded_by' => $this->w['mccUser']->id, 'status' => 'accepted', 'payment_status' => 'unpaid', 'amount_paid' => 0]));
        }
        $next = $month->copy()->addMonth()->addDays(2);
        $this->unscoped(fn () => MilkSale::create(['supplier_account_id' => $this->w['f1']->id, 'customer_account_id' => $this->w['mcc']->id, 'quantity' => '10', 'unit_price' => '100', 'sale_at' => $next, 'recorded_by' => $this->w['mccUser']->id, 'status' => 'accepted', 'payment_status' => 'unpaid', 'amount_paid' => 0]));
        $this->charge(['name' => 'Monthly levy', 'recurrence' => 'monthly', 'amount' => '10.00']);
        $run = fn (CarbonInterface $a, CarbonInterface $b) => $this->generate(['period_start' => $a->format('Y-m-d'), 'period_end' => $b->format('Y-m-d')])->assertSessionHasNoErrors();

        $run($month->copy(), $month->copy()->addDays(10));              // first half of month 1: applied
        $run($month->copy()->addDays(11), $month->copy()->addDays(25)); // rest of month 1: not again
        $run($next->copy()->startOfMonth(), $next->copy()->endOfMonth()->min(now()->subDay())); // month 2: applied again

        $this->assertSame(2, $this->unscoped(fn () => PayrollDeduction::query()->count()));
        $this->assertInvariants();
    }

    public function test_charges_respect_targets_activity_and_effective_dates(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $this->sale($this->w['f2'], '10', '100');
        $targeted = $this->charge(['name' => 'Only F1', 'apply_to_all_suppliers' => false]);
        $this->unscoped(fn () => ChargeSupplier::create(['charge_id' => $targeted->id, 'supplier_account_id' => $this->w['f1']->id]));
        $this->charge(['name' => 'Inactive', 'is_active' => false]);
        $this->charge(['name' => 'Expired', 'effective_to' => now()->subDays(60)]);
        $this->charge(['name' => 'Not yet', 'effective_from' => now()->addDays(60)]);
        $this->charge(['name' => 'Other MCC fee', 'customer_account_id' => $this->w['other']->id]);

        $this->generate();

        $this->assertSame(['Only F1'], $this->unscoped(fn () => PayrollDeduction::query()->pluck('description')->all()));
        $this->assertSame('1000.00', $this->payslip($this->w['f2'])->net_amount);
        $this->assertSame('900.00', $this->payslip($this->w['f1'])->net_amount);
    }

    // --------------------------------------------------------------- payment

    public function test_a_payslip_is_paid_once_by_the_paying_account_with_permission(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $this->generate();
        $slip = $this->payslip($this->w['f1']);
        $mcc = fn () => $this->inAccount($this->w['mccUser'], $this->w['mcc']);

        $this->inAccount($this->w['f1User'], $this->w['f1'])->post("/payslips/{$slip->id}/pay")->assertForbidden();
        $this->inAccount($this->memberOf($this->w['mcc'], ['payroll.manage'], 'no-approve'), $this->w['mcc'])->post("/payslips/{$slip->id}/pay")->assertForbidden();
        $this->inAccount($this->w['otherUser'], $this->w['other'])->post("/payslips/{$slip->id}/pay")->assertNotFound();
        $mcc()->post("/payslips/{$slip->id}/pay", ['payment_date' => now()->addDays(3)->format('Y-m-d\TH:i')])->assertSessionHasErrors('payment_date');

        $mcc()->post("/payslips/{$slip->id}/pay")->assertSessionHasNoErrors();
        $paid = $this->unscoped(fn () => $slip->fresh());
        $this->assertSame(['paid', $this->w['mccUser']->id], [$paid->status, $paid->paid_by]);
        $this->assertNotNull($paid->payment_date);

        $mcc()->post("/payslips/{$slip->id}/pay")->assertSessionHasErrors(['payslip' => __('resources.errors.payslip_already_paid')]);
        $this->assertSame(1, AuditLog::query()->where('action', 'payroll.payslip_paid')->count());
    }

    public function test_a_payslip_with_nothing_to_pay_cannot_be_paid(): void
    {
        $this->sale($this->w['f1'], '1', '100');
        $this->charge(['amount' => '500.00']);
        $this->generate();
        $slip = $this->payslip($this->w['f1']);
        $this->assertSame('0.00', $slip->net_amount);

        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post("/payslips/{$slip->id}/pay")->assertSessionHasErrors(['payslip' => __('resources.errors.nothing_to_pay')]);
        $this->assertSame('generated', $this->unscoped(fn () => $slip->fresh()->status));
    }

    // -------------------------------------------------------- loan deductions

    private function loanTo($supplier, string $principal = '500.00', $lender = null): Loan
    {
        return $this->unscoped(fn () => Loan::create(['lender_account_id' => ($lender ?? $this->w['mcc'])->id, 'borrower_account_id' => $supplier->id, 'borrower_type' => 'supplier', 'principal' => $principal, 'currency' => 'RWF', 'disbursement_date' => now()->subDays(60), 'status' => 'active', 'amount_repaid' => 0]));
    }

    public function test_a_loan_can_be_deducted_from_a_payslip_keeping_everything_consistent(): void
    {
        $this->sale($this->w['f1'], '10', '100'); // gross 1000
        $loan = $this->loanTo($this->w['f1'], '500.00');
        $this->generate();
        $slip = $this->payslip($this->w['f1']);
        $mcc = fn () => $this->inAccount($this->w['mccUser'], $this->w['mcc']);

        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $loan->id, 'amount' => '200.25'])->assertSessionHasNoErrors();

        $s = $this->unscoped(fn () => $slip->fresh());
        $this->assertSame(['1000.00', '200.25', '799.75'], [$s->gross_amount, $s->total_deductions, $s->net_amount]);
        $l = $this->unscoped(fn () => $loan->fresh());
        $this->assertSame(['200.25', 'active'], [$l->amount_repaid, $l->status]);
        $r = $this->unscoped(fn () => LoanRepayment::query()->sole());
        $this->assertSame(['payroll', '200.25'], [$r->source, $r->amount]);
        $this->assertSame('799.75', $this->unscoped(fn () => PayrollRun::query()->sole()->total_amount));
        $this->assertInvariants();

        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $loan->id, 'amount' => '10'])->assertSessionHasErrors(['loan_id' => __('resources.errors.loan_already_deducted')]);
    }

    public function test_loan_deductions_are_bounded_and_atomic(): void
    {
        $this->sale($this->w['f1'], '1', '100'); // gross 100
        $big = $this->loanTo($this->w['f1'], '5000.00');
        $small = $this->loanTo($this->w['f1'], '30.00');
        $theirs = $this->loanTo($this->w['f2'], '100.00');
        $foreign = $this->loanTo($this->w['f1'], '100.00', $this->w['other']);
        $this->generate();
        $slip = $this->payslip($this->w['f1']);
        $mcc = fn () => $this->inAccount($this->w['mccUser'], $this->w['mcc']);

        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $big->id, 'amount' => '100.01'])->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_net')]);
        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $small->id, 'amount' => '30.01'])->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_outstanding')]);
        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $theirs->id, 'amount' => '10'])->assertSessionHasErrors(['loan_id' => __('resources.errors.loan_not_deductible')]);
        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $foreign->id, 'amount' => '10'])->assertSessionHasErrors('loan_id');
        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $big->id, 'amount' => '0'])->assertSessionHasErrors('amount');
        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $big->id, 'amount' => '-5'])->assertSessionHasErrors('amount');

        $this->assertSame('100.00', $this->unscoped(fn () => $slip->fresh()->net_amount), 'nothing changed');
        $this->assertSame(0, $this->unscoped(fn () => LoanRepayment::query()->count()));

        $mcc()->post("/payslips/{$slip->id}/deductions", ['loan_id' => $small->id, 'amount' => '30.00'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $this->unscoped(fn () => $small->fresh()->status));
        $this->assertSame('70.00', $this->unscoped(fn () => $slip->fresh()->net_amount));
        $this->assertInvariants();
    }

    public function test_a_paid_payslip_is_frozen(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $loan = $this->loanTo($this->w['f1']);
        $this->generate();
        $slip = $this->payslip($this->w['f1']);
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post("/payslips/{$slip->id}/pay");

        $this->post("/payslips/{$slip->id}/deductions", ['loan_id' => $loan->id, 'amount' => '10'])->assertSessionHasErrors(['amount' => __('resources.errors.payslip_locked')]);
        $this->assertSame('1000.00', $this->unscoped(fn () => $slip->fresh()->net_amount));
    }

    // ------------------------------------------------------------- visibility

    public function test_suppliers_see_only_their_own_payslips_and_cannot_act_on_them(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $this->sale($this->w['f2'], '10', '200');
        $this->charge(['amount' => '10.00']);
        $this->generate();
        $mine = $this->payslip($this->w['f1']);
        $theirs = $this->payslip($this->w['f2']);

        $this->inAccount($this->w['f1User'], $this->w['f1'])->getJson('/payslips')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->get("/payslips/{$mine->id}")->assertOk()->assertSee('Membership fee')->assertDontSee(__('finance.payroll.pay'));
        $this->get("/payslips/{$theirs->id}")->assertNotFound();
        $this->getJson('/payroll-runs')->assertJsonCount(0, 'data');
        $this->getJson('/payroll-deductions')->assertJsonCount(1, 'data');
        $this->post("/payslips/{$mine->id}/pay")->assertForbidden();
        $this->post("/payslips/{$mine->id}/deductions", ['loan_id' => (string) Str::uuid(), 'amount' => '1'])->assertForbidden();

        $this->inAccount($this->w['otherUser'], $this->w['other'])->get("/payslips/{$mine->id}")->assertNotFound();
        $this->getJson('/payslips')->assertJsonCount(0, 'data');
        $this->getJson('/payroll-deductions')->assertJsonCount(0, 'data');
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->getJson('/payslips')->assertJsonCount(2, 'data');
    }

    public function test_only_authorised_members_can_generate_runs(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $viewer = $this->memberOf($this->w['mcc'], ['payroll.view'], 'viewer');

        $this->inAccount($viewer, $this->w['mcc'])->get('/payroll-runs')->assertOk()->assertDontSee(route('payroll-runs.generate'), false);
        $this->get('/payroll-runs/generate')->assertForbidden();
        $this->post('/payroll-runs/generate', ['period_start' => now()->subDays(5)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertForbidden();
        $this->inAccount($this->w['f1User'], $this->w['f1'])->get('/payroll-runs/generate')->assertForbidden();
        $this->assertSame(0, $this->unscoped(fn () => PayrollRun::query()->count()));
    }

    public function test_runs_and_payslips_are_never_deleted_or_edited(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $this->generate();
        $run = $this->unscoped(fn () => PayrollRun::query()->sole());
        $slip = $this->payslip($this->w['f1']);
        $this->inAccount($this->w['mccUser'], $this->w['mcc']);

        foreach (["/payroll-runs/{$run->id}", "/payslips/{$slip->id}"] as $url) {
            $this->get("{$url}/edit")->assertNotFound();
            $this->put($url, ['status' => 'paid'])->assertNotFound();
            $this->delete($url)->assertNotFound();
        }
    }

    public function test_payroll_pages_render(): void
    {
        $this->sale($this->w['f1'], '10', '100');
        $this->loanTo($this->w['f1']);
        $this->generate();
        $run = $this->unscoped(fn () => PayrollRun::query()->sole());
        $slip = $this->payslip($this->w['f1']);
        $this->inAccount($this->w['mccUser'], $this->w['mcc']);

        foreach (['/payroll-runs', "/payroll-runs/{$run->id}", '/payslips', "/payslips/{$slip->id}", '/payroll-runs/generate', '/charges', '/charges/create', '/payroll-suppliers'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
            $x = new \DOMXPath($doc);
            $this->assertSame(1, $x->query('//main//h1')->length, $url);

            foreach ($x->query('//main//input[not(@type="hidden") and not(@type="checkbox")] | //main//select | //main//textarea') as $c) {
                $id = $c->getAttribute('id');
                $this->assertTrue($id !== '' && $x->query("//label[@for='{$id}']")->length > 0, "{$url}: unlabelled {$c->getAttribute('name')}");
            }
        }

        $this->get("/payslips/{$slip->id}")->assertSee(__('finance.payroll.pay'))->assertSee(__('finance.payroll.deduct'));
        $this->get('/locale/rw');
        $this->get('/payroll-runs/generate')->assertOk()->assertSee('Tegura umushahara');
    }
}
