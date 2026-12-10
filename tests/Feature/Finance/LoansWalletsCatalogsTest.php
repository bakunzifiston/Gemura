<?php

namespace Tests\Feature\Finance;

use App\Models\AccountingTransactionEntry;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\PayrollPeriod;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

class LoansWalletsCatalogsTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private function lenders(): array
    {
        [$mcc, $mccUser] = $this->dairyParty('Lender MCC', ['loans.manage', 'loans.export', 'wallets.manage', 'wallets.adjust', 'view_suppliers']);
        [$farm, $farmUser] = $this->dairyParty('Borrower Farm', ['loans.view', 'loans.edit', 'loans.create']);
        [$other, $otherUser] = $this->dairyParty('Stranger', ['loans.manage']);
        $this->relate($mcc, $farm);

        return compact('mcc', 'mccUser', 'farm', 'farmUser', 'other', 'otherUser');
    }

    private function loan(array $w, array $extra = [])
    {
        return $this->postAs($w['mccUser'], $w['mcc'], 'loans', array_merge([
            'borrower_type' => 'supplier', 'borrower_account_id' => $w['farm']->id, 'principal' => '1000.00', 'currency' => 'RWF',
            'disbursement_date' => now()->subDays(30)->format('Y-m-d\TH:i'),
        ], $extra));
    }

    private function theLoan(): Loan
    {
        return $this->unscoped(fn () => Loan::query()->sole());
    }

    private function repay(array $w, Loan $loan, string $amount, array $extra = [])
    {
        return $this->inAccount($w['mccUser'], $w['mcc'])->post('/loan-repayments', array_merge(['loan_id' => $loan->id, 'amount' => $amount, 'repayment_date' => now()->subDay()->format('Y-m-d\TH:i')], $extra));
    }

    // -------------------------------------------------------------------- loans

    public function test_a_lender_registers_a_loan_to_one_of_its_suppliers(): void
    {
        $w = $this->lenders();

        $this->loan($w)->assertSessionHasNoErrors();

        $l = $this->theLoan();
        $this->assertSame([$w['mcc']->id, $w['farm']->id, '1000.00', '0.00', 'active', 'RWF'], [$l->lender_account_id, $l->borrower_account_id, $l->principal, $l->amount_repaid, $l->status, $l->currency]);
        $this->assertSame(1, AuditLog::query()->where('action', 'loans.created')->count());
    }

    public function test_loan_validation(): void
    {
        $w = $this->lenders();

        $this->loan($w, ['borrower_account_id' => $w['other']->id])->assertSessionHasErrors('borrower_account_id'); // no relationship: not even selectable
        $this->loan($w, ['borrower_account_id' => $w['mcc']->id])->assertSessionHasErrors('borrower_account_id');
        $this->loan($w, ['borrower_account_id' => null])->assertSessionHasErrors('borrower_account_id');
        $this->loan($w, ['borrower_type' => 'other', 'borrower_account_id' => null, 'borrower_name' => 'Local trader'])->assertSessionHasNoErrors();
        $this->loan($w, ['principal' => '0'])->assertSessionHasErrors('principal');
        $this->loan($w, ['principal' => '-5'])->assertSessionHasErrors('principal');
        $this->loan($w, ['principal' => '10.005'])->assertSessionHasErrors('principal');
        $this->loan($w, ['currency' => 'USD'])->assertSessionHasErrors('currency');
        $this->loan($w, ['borrower_type' => 'wizard'])->assertSessionHasErrors('borrower_type');
        $this->loan($w, ['due_date' => now()->subDays(40)->format('Y-m-d\TH:i')])->assertSessionHasErrors(['due_date' => __('resources.errors.due_before_disbursement')]);
        $this->loan($w, ['disbursement_date' => now()->addDays(5)->format('Y-m-d\TH:i')])->assertSessionHasErrors('disbursement_date');
        $this->assertSame(1, $this->unscoped(fn () => Loan::query()->count()));
    }

    public function test_repayments_follow_exact_arithmetic_and_close_the_loan(): void
    {
        $w = $this->lenders();
        $this->loan($w, ['principal' => '0.30']);
        $loan = $this->theLoan();

        $this->repay($w, $loan, '0.10')->assertSessionHasNoErrors();
        $this->repay($w, $loan, '0.20')->assertSessionHasNoErrors(); // 0.1 + 0.2 closes 0.30 exactly

        $l = $this->unscoped(fn () => $loan->fresh());
        $this->assertSame(['0.30', 'closed'], [$l->amount_repaid, $l->status]);
        $this->repay($w, $loan, '0.01')->assertSessionHasErrors(['amount' => __('resources.errors.loan_closed')]);
        $this->assertSame(2, AuditLog::query()->where('action', 'loans.repayment_recorded')->count());
    }

    public function test_a_repayment_can_never_exceed_the_outstanding_amount(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();

        $this->repay($w, $loan, '1000.01')->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_outstanding')]);
        $this->repay($w, $loan, '0')->assertSessionHasErrors('amount');
        $this->repay($w, $loan, '-1')->assertSessionHasErrors('amount');
        $this->repay($w, $loan, '10.005')->assertSessionHasErrors('amount');
        $this->repay($w, $loan, '400')->assertSessionHasNoErrors();
        $this->repay($w, $loan, '600.01')->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_outstanding')]);
        $this->repay($w, $loan, '600')->assertSessionHasNoErrors();
        $this->assertSame('1000.00', $this->unscoped(fn () => $loan->fresh()->amount_repaid));
    }

    public function test_repayment_dates_are_bounded(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();

        $this->repay($w, $loan, '10', ['repayment_date' => now()->subDays(60)->format('Y-m-d\TH:i')])->assertSessionHasErrors(['repayment_date' => __('resources.errors.before_disbursement')]);
        $this->repay($w, $loan, '10', ['repayment_date' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('repayment_date');
        $this->assertSame(0, $this->unscoped(fn () => LoanRepayment::query()->count()));
    }

    public function test_the_loan_always_equals_the_sum_of_its_repayments(): void
    {
        $w = $this->lenders();
        $this->loan($w, ['principal' => '99999.99']);
        $loan = $this->theLoan();
        mt_srand(7);

        foreach (range(1, 30) as $i) {
            $this->repay($w, $loan, number_format(mt_rand(1, 500000) / 100, 2, '.', ''));
        }

        $l = $this->unscoped(fn () => $loan->fresh());
        $sum = $this->unscoped(fn () => (string) LoanRepayment::query()->where('loan_id', $loan->id)->sum('amount'));
        $this->assertSame(0, bccomp($sum, (string) $l->amount_repaid, 2));
        $this->assertLessThanOrEqual(0, bccomp((string) $l->amount_repaid, (string) $l->principal, 2));
    }

    public function test_principal_and_borrower_are_frozen_once_repayments_exist_and_loans_are_never_deleted(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();
        $edit = fn (array $p) => $this->inAccount($w['mccUser'], $w['mcc'])->put("/loans/{$loan->id}", array_merge(['borrower_type' => 'supplier', 'borrower_account_id' => $w['farm']->id, 'principal' => '1000.00', 'currency' => 'RWF', 'disbursement_date' => now()->subDays(30)->format('Y-m-d\TH:i')], $p));

        $edit(['principal' => '1200.00', 'notes' => 'topped up'])->assertSessionHasNoErrors();
        $this->repay($w, $loan, '100');
        $edit(['principal' => '900.00'])->assertSessionHasErrors(['principal' => __('resources.errors.loan_has_repayments')]);
        $edit(['principal' => '1200.00', 'notes' => 'still editable'])->assertSessionHasNoErrors();
        $this->delete("/loans/{$loan->id}")->assertNotFound();
    }

    public function test_the_borrower_sees_the_loan_but_only_the_lender_changes_it(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();

        $this->inAccount($w['farmUser'], $w['farm'])->getJson('/loans')->assertJsonCount(1, 'data');
        $this->put("/loans/{$loan->id}", ['borrower_type' => 'supplier', 'borrower_account_id' => $w['farm']->id, 'principal' => '1.00', 'currency' => 'RWF', 'disbursement_date' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors(['notes' => __('resources.errors.owner_only')]);
        $this->post('/loan-repayments', ['loan_id' => $loan->id, 'amount' => '10', 'repayment_date' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors(['amount' => __('resources.errors.owner_only')]);
        $this->assertSame('1000.00', $this->unscoped(fn () => $loan->fresh()->principal));

        $this->inAccount($w['otherUser'], $w['other'])->getJson('/loans')->assertJsonCount(0, 'data');
        $this->get("/loans/{$loan->id}")->assertNotFound();
        $this->post('/loan-repayments', ['loan_id' => $loan->id, 'amount' => '10', 'repayment_date' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors('loan_id');
    }

    public function test_repayments_are_immutable_records(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();
        $this->repay($w, $loan, '100');
        $r = $this->unscoped(fn () => LoanRepayment::query()->sole());

        $this->get("/loan-repayments/{$r->id}")->assertOk();
        $this->get("/loan-repayments/{$r->id}/edit")->assertNotFound();
        $this->put("/loan-repayments/{$r->id}", ['amount' => '1'])->assertNotFound();
        $this->delete("/loan-repayments/{$r->id}")->assertNotFound();
        $this->get("/loans/{$loan->id}")->assertOk()->assertSee('100.00');
    }

    public function test_loan_pages_render_and_require_permissions(): void
    {
        $w = $this->lenders();
        $this->loan($w);
        $loan = $this->theLoan();
        $viewer = $this->memberOf($w['mcc'], ['loans.view'], 'viewer');

        $this->inAccount($w['mccUser'], $w['mcc'])->get('/loans')->assertOk()->assertSee('1,000.00')->assertSee('1000');
        $this->get("/loans/{$loan->id}")->assertOk();
        $this->get('/loans/create')->assertOk();
        $this->inAccount($viewer, $w['mcc'])->get("/loans/{$loan->id}")->assertOk();
        $this->post('/loans', [])->assertForbidden();
        $this->post('/loan-repayments', [])->assertForbidden();
        $this->inAccount($this->memberOf($w['mcc'], ['view_sales'], 'none'), $w['mcc'])->get('/loans')->assertForbidden();
    }

    // ------------------------------------------------------------------ wallets

    private function wallet(array $w, array $extra = [])
    {
        return $this->postAs($w['mccUser'], $w['mcc'], 'wallets', array_merge(['type' => 'regular', 'status' => 'active', 'currency' => 'RWF'], $extra));
    }

    public function test_wallets_start_at_zero_with_a_generated_code_and_one_default(): void
    {
        $w = $this->lenders();

        $this->wallet($w, ['is_default' => '1', 'balance' => '999999', 'code' => 'HACK'])->assertSessionHasNoErrors();
        $this->wallet($w, ['is_default' => '1', 'is_joint' => '1'])->assertSessionHasNoErrors();

        $wallets = $this->unscoped(fn () => Wallet::query()->orderBy('id')->get());
        $this->assertSame(['0.00', '0.00'], [$wallets[0]->balance, $wallets[1]->balance], 'a balance cannot be typed in');
        $this->assertMatchesRegularExpression('/^WLT-[A-Z0-9]{8}$/', $wallets[0]->code);
        $this->assertTrue($wallets[1]->is_joint);
        $this->assertSame([false, true], $this->unscoped(fn () => Wallet::query()->orderBy('id')->pluck('is_default')->all()), 'the newest default replaces the old one');
    }

    public function test_default_and_status_rules(): void
    {
        $w = $this->lenders();
        $this->wallet($w, ['is_default' => '1']);
        $w1 = $this->unscoped(fn () => Wallet::query()->sole());
        $payload = fn (array $p) => array_merge(['type' => 'regular', 'status' => 'active', 'currency' => 'RWF', 'is_default' => '1'], $p);
        $this->inAccount($w['mccUser'], $w['mcc']);

        $this->put("/wallets/{$w1->id}", $payload(['is_default' => '0']))->assertSessionHasErrors(['is_default' => __('resources.errors.default_wallet_required')]);
        $this->put("/wallets/{$w1->id}", $payload(['status' => 'inactive']))->assertSessionHasErrors(['is_default' => __('resources.errors.default_wallet_inactive')]);
        $this->wallet($w, ['type' => 'saving']);
        $second = $this->unscoped(fn () => Wallet::query()->where('type', 'saving')->sole());
        $this->put("/wallets/{$second->id}", $payload(['is_default' => '0', 'status' => 'inactive']))->assertSessionHasNoErrors();

        $this->put("/wallets/{$second->id}", $payload(['is_default' => '0', 'status' => 'active']));
        $this->post("/wallets/{$second->id}/adjust", ['amount' => '50', 'reason' => 'Opening deposit'])->assertSessionHasNoErrors();
        $this->put("/wallets/{$second->id}", $payload(['is_default' => '0', 'status' => 'inactive']))->assertSessionHasErrors(['status' => __('resources.errors.wallet_has_balance')]);
        $this->delete("/wallets/{$second->id}")->assertNotFound();
    }

    public function test_balance_changes_only_through_audited_adjustments_that_never_go_negative(): void
    {
        $w = $this->lenders();
        $this->wallet($w);
        $wallet = $this->unscoped(fn () => Wallet::query()->sole());
        $adjust = fn (string $amount, string $reason = 'Cash deposit') => $this->inAccount($w['mccUser'], $w['mcc'])->post("/wallets/{$wallet->id}/adjust", ['amount' => $amount, 'reason' => $reason]);
        $balance = fn () => $this->unscoped(fn () => $wallet->fresh()->balance);

        $adjust('100.10')->assertSessionHasNoErrors();
        $adjust('0.20')->assertSessionHasNoErrors();
        $this->assertSame('100.30', $balance());
        $adjust('-100.31')->assertSessionHasErrors(['amount' => __('resources.errors.wallet_negative')]);
        $adjust('-100.30', 'Withdrawal')->assertSessionHasNoErrors();
        $this->assertSame('0.00', $balance());
        $adjust('0')->assertSessionHasErrors('amount');
        $adjust('5', 'x')->assertSessionHasErrors('reason');
        $adjust('abc')->assertSessionHasErrors('amount');
        $adjust('1.005')->assertSessionHasErrors('amount');

        $log = AuditLog::query()->where('action', 'wallets.adjusted')->orderBy('id')->first();
        $this->assertEquals(['before' => '0.00', 'after' => '100.10', 'amount' => '100.10', 'reason' => 'Cash deposit'], $log->changes);
        $this->assertSame(3, AuditLog::query()->where('action', 'wallets.adjusted')->count());
    }

    public function test_adjusting_a_wallet_needs_its_own_permission_and_stays_in_the_account(): void
    {
        $w = $this->lenders();
        $this->wallet($w);
        $wallet = $this->unscoped(fn () => Wallet::query()->sole());
        $manager = $this->memberOf($w['mcc'], ['wallets.manage'], 'manager'); // manage does not imply adjust

        $this->inAccount($manager, $w['mcc'])->post("/wallets/{$wallet->id}/adjust", ['amount' => '10', 'reason' => 'sneaky top-up'])->assertForbidden();
        $this->get("/wallets/{$wallet->id}")->assertOk()->assertDontSee(__('finance.wallet.adjust_submit'));
        $this->inAccount($w['otherUser'], $w['other'])->post("/wallets/{$wallet->id}/adjust", ['amount' => '10', 'reason' => 'cross account'])->assertNotFound();
        $this->get("/wallets/{$wallet->id}")->assertNotFound();
        $this->assertSame('0.00', $this->unscoped(fn () => $wallet->fresh()->balance));
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/wallets/{$wallet->id}")->assertOk()->assertSee(__('finance.wallet.adjust_submit'));
    }

    // ---------------------------------------------------------------- catalogs

    public function test_inventory_catalogs_are_platform_managed_and_protected_while_in_use(): void
    {
        $platform = $this->platformUser();
        $this->actingAs($platform);

        $this->post('/platform/inventory-categories', ['name' => 'Veterinary', 'sort_order' => 1])->assertSessionHasNoErrors();
        $cat = InventoryItemCategory::query()->sole();
        $this->post('/platform/inventory-items', ['name' => 'Mastitis tube', 'code' => 'VET-1', 'category_id' => $cat->id, 'unit' => 'pc', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post('/platform/inventory-items', ['name' => 'Dup', 'code' => 'VET-1', 'category_id' => $cat->id])->assertSessionHasErrors('code');
        $this->post('/platform/inventory-items', ['name' => 'No category'])->assertSessionHasErrors('category_id');
        $item = InventoryItem::query()->sole();

        $this->deleteJson("/platform/inventory-categories/{$cat->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'category_has_items');
        $this->get('/platform/inventory-categories')->assertOk()->assertSee('Veterinary');
        $this->get("/platform/inventory-categories/{$cat->id}")->assertOk()->assertSee('Mastitis tube');

        $account = $this->makeAccount();
        DB::table('products')->insert(['id' => (string) Str::uuid(), 'name' => 'P', 'price' => 10, 'account_id' => $account->id, 'inventory_item_id' => $item->id, 'updated_at' => now()]);
        $this->deleteJson("/platform/inventory-items/{$item->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'item_in_use');

        [$mcc, $mccUser] = $this->dairyParty('MCC', self::MCC_CODES);
        $this->inAccount($mccUser, $mcc)->get('/platform/inventory-items')->assertForbidden();
    }

    public function test_payroll_period_names_are_unique_whatever_the_case(): void
    {
        $this->actingAs($this->platformUser(['platform.chart_of_accounts.manage']));
        $period = fn (array $p) => $this->post('/platform/payroll-periods', array_merge(['period_name' => 'Jan 2026', 'start_date' => '2026-01-01T00:00', 'end_date' => '2026-01-31T00:00', 'status' => 'draft'], $p));

        $period([])->assertSessionHasNoErrors();

        foreach (['Jan 2026', 'jan 2026', ' JAN 2026 '] as $name) {
            $period(['period_name' => $name, 'start_date' => '2026-03-01T00:00', 'end_date' => '2026-03-31T00:00'])->assertSessionHasErrors('period_name');
        }

        $this->assertSame(1, PayrollPeriod::query()->count());
        $period(['period_name' => 'Feb 2026', 'start_date' => '2026-02-01T00:00', 'end_date' => '2026-02-28T00:00'])->assertSessionHasNoErrors();

        $jan = PayrollPeriod::query()->where('period_name', 'Jan 2026')->sole();
        $this->put("/platform/payroll-periods/{$jan->id}", ['period_name' => 'Jan 2026', 'start_date' => '2026-01-01T00:00', 'end_date' => '2026-01-31T00:00', 'status' => 'open'])->assertSessionHasNoErrors();
        $this->put("/platform/payroll-periods/{$jan->id}", ['period_name' => 'feb 2026', 'start_date' => '2026-01-01T00:00', 'end_date' => '2026-01-31T00:00', 'status' => 'open'])->assertSessionHasErrors('period_name');
    }

    public function test_payroll_periods_cannot_overlap_and_are_protected_while_used(): void
    {
        $platform = $this->platformUser(['platform.chart_of_accounts.manage']);
        $this->actingAs($platform);
        $period = fn (array $p) => $this->post('/platform/payroll-periods', array_merge(['period_name' => 'Jan', 'start_date' => '2026-01-01T00:00', 'end_date' => '2026-01-31T23:59', 'status' => 'draft'], $p));

        $period([])->assertSessionHasNoErrors();
        $period(['period_name' => 'Overlap', 'start_date' => '2026-01-15T00:00', 'end_date' => '2026-02-15T00:00'])->assertSessionHasErrors(['start_date' => __('resources.errors.period_overlap')]);
        $period(['period_name' => 'Backwards', 'start_date' => '2026-03-10T00:00', 'end_date' => '2026-03-01T00:00'])->assertSessionHasErrors(['end_date' => __('resources.errors.end_before_start')]);
        $period(['period_name' => 'Bad status', 'start_date' => '2026-03-01T00:00', 'end_date' => '2026-03-31T00:00', 'status' => 'wild'])->assertSessionHasErrors('status');
        $period(['period_name' => 'Feb', 'start_date' => '2026-02-01T00:00', 'end_date' => '2026-02-28T00:00'])->assertSessionHasNoErrors();

        $jan = PayrollPeriod::query()->where('period_name', 'Jan')->sole();
        $this->put("/platform/payroll-periods/{$jan->id}", ['period_name' => 'January', 'start_date' => '2026-01-01T00:00', 'end_date' => '2026-01-31T23:59', 'status' => 'open'])->assertSessionHasNoErrors();
        $account = $this->makeAccount();
        DB::table('payroll_runs')->insert(['id' => (string) Str::uuid(), 'account_id' => $account->id, 'period_id' => $jan->id, 'run_date' => now(), 'status' => 'completed', 'total_amount' => 0, 'updated_at' => now()]);
        $this->deleteJson("/platform/payroll-periods/{$jan->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'period_in_use');

        $this->actingAs($this->platformUser(['platform.reference_data.manage']))->get('/platform/payroll-periods')->assertForbidden();
    }

    // ------------------------------------------------------ platform chart admin

    public function test_the_shared_chart_is_maintained_by_platform_staff_with_integrity_rules(): void
    {
        $c = $this->chart();
        $platform = $this->platformUser(['platform.chart_of_accounts.manage']);
        $this->actingAs($platform);
        $acct = fn (array $p) => $this->post('/platform/chart-of-accounts', array_merge(['code' => '1100', 'name' => 'Petty cash', 'account_type' => 'Asset', 'is_active' => '1'], $p));

        $acct([])->assertSessionHasNoErrors();
        $acct([])->assertSessionHasErrors('code');
        $acct(['code' => '1101', 'account_type' => 'Crypto'])->assertSessionHasErrors('account_type');
        $acct(['code' => '1102', 'parent_id' => $c['payable']->id])->assertSessionHasErrors(['parent_id' => __('resources.errors.parent_type_mismatch')]);
        $acct(['code' => '1103', 'parent_id' => $c['cash']->id])->assertSessionHasNoErrors();

        $child = ChartOfAccount::query()->where('code', '1103')->sole();
        $this->put("/platform/chart-of-accounts/{$c['cash']->id}", ['code' => '1000', 'name' => 'Cash', 'account_type' => 'Asset', 'parent_id' => $child->id, 'is_active' => '1'])->assertSessionHasErrors(['parent_id' => __('resources.errors.parent_cycle')]);
        $this->put("/platform/chart-of-accounts/{$c['cash']->id}", ['code' => '1000', 'name' => 'Cash', 'account_type' => 'Asset', 'parent_id' => $c['cash']->id, 'is_active' => '1'])->assertSessionHasErrors(['parent_id' => __('resources.errors.parent_is_self')]);
        $this->deleteJson("/platform/chart-of-accounts/{$c['cash']->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'chart_has_children');

        // Once postings use an account, its code and type are frozen but its name is not, and it cannot be deleted.
        [$a, $user] = $this->ledgerParty();
        $this->inAccount($user, $a)->post('/journal', $this->journalPayload([[$c['sales']->id, '', '5.00'], [$c['feed']->id, '5.00', '']]));
        $this->assertGreaterThan(0, $this->unscoped(fn () => AccountingTransactionEntry::query()->count()));
        $this->actingAs($platform);
        $this->put("/platform/chart-of-accounts/{$c['feed']->id}", ['code' => '5001', 'name' => 'Feed', 'account_type' => 'Expense', 'is_active' => '1'])->assertSessionHasErrors(['code' => __('resources.errors.chart_in_use')]);
        $this->put("/platform/chart-of-accounts/{$c['feed']->id}", ['code' => '5000', 'name' => 'Animal feed', 'account_type' => 'Expense', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->deleteJson("/platform/chart-of-accounts/{$c['feed']->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'chart_in_use');
        $this->put("/platform/chart-of-accounts/{$c['feed']->id}", ['code' => '5000', 'name' => 'Animal feed', 'account_type' => 'Expense', 'is_active' => '0'])->assertSessionHasNoErrors();

        $this->actingAs($this->platformUser(['platform.reference_data.manage']))->get('/platform/chart-of-accounts')->assertForbidden();
    }
}
