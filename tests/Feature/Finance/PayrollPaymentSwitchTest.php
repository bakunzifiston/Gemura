<?php

namespace Tests\Feature\Finance;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\PayrollPayslip;
use App\Services\Admin\DataHealthService;
use App\Services\Finance\PayrollAuthority;
use App\Services\Finance\PayrollPaymentSwitch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

/**
 * D2 payroll (Option A, 10 December 2026): payments are only RECORDED, behind a global switch that nobody can bypass, and the
 * "generator cannot record the payment" rule is decided separately for every MCC.
 */
class PayrollPaymentSwitchTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private const APPROVER = ['payroll.manage', 'payroll.approve', 'view_sales', 'view_suppliers'];

    /** An MCC with one payroll maker/approver and one supplier farm with a sale, plus its generated payslip. */
    private function mccWithPayslip(string $name): array
    {
        [$mcc, $maker] = $this->dairyParty($name, self::APPROVER);
        [$farm] = $this->dairyParty($name.' Farm', ['payroll.view', 'view_sales']);
        $this->relate($mcc, $farm);
        $this->saleBetween($farm, $mcc, $maker, ['quantity' => '100.00', 'unit_price' => '400.00', 'status' => 'accepted', 'sale_at' => now()->subDays(5)]);

        return [$mcc, $maker, $this->generate($mcc, $maker, $farm)];
    }

    private function generate(Account $mcc, $maker, Account $farm): PayrollPayslip
    {
        $this->inAccount($maker, $mcc)->post('/payroll-runs/generate', ['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        return $this->unscoped(fn () => PayrollPayslip::query()->where('supplier_account_id', $farm->id)->firstOrFail());
    }

    private function record($user, Account $mcc, PayrollPayslip $slip)
    {
        return $this->inAccount($user, $mcc)->post("/payslips/{$slip->id}/pay");
    }

    private function slipStatus(PayrollPayslip $slip): string
    {
        return $this->unscoped(fn () => $slip->fresh()->status);
    }

    private function platformAdmin(array $codes = ['platform.payroll.switch'])
    {
        return $this->platformUser($codes);
    }

    // ------------------------------------------------------------------ the master switch

    public function test_payments_are_off_by_default_for_everyone_including_accountants_and_system_administrators(): void
    {
        config(['finance.payroll_separation_of_duties' => 'off']);
        [$mcc, $maker, $slip] = $this->mccWithPayslip('Default Off MCC');
        $accountant = $this->memberOf($mcc, ['payroll.approve', 'payroll.view'], 'accountant');
        $systemAdmin = $this->memberOf($mcc, ['payroll.approve', 'payroll.manage'], 'system_admin');

        foreach ([$maker, $accountant, $systemAdmin] as $who) {
            $this->record($who, $mcc, $slip)->assertSessionHasErrors('payslip');
        }

        $this->assertSame('generated', $this->slipStatus($slip));
        $this->assertSame(3, $this->unscoped(fn () => AuditLog::query()->where('action', 'payroll.payment_refused')->count()));
        $this->inAccount($accountant, $mcc)->get("/payslips/{$slip->id}")->assertOk()->assertSee('switched off by the platform')->assertDontSee('Record payment');
    }

    public function test_the_server_setting_and_the_platform_switch_must_both_be_on(): void
    {
        config(['finance.payroll_separation_of_duties' => 'off']);
        [$mcc, $maker, $slip] = $this->mccWithPayslip('Both Needed MCC');

        config(['finance.payroll_payments_enabled' => true]);
        $this->record($maker, $mcc, $slip)->assertSessionHasErrors('payslip');

        config(['finance.payroll_payments_enabled' => false]);
        $this->unscoped(fn () => DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'entity_type' => 'payroll_payments_switch', 'entity_id' => 'payroll_payments', 'action' => PayrollPaymentSwitch::ACTION, 'changes' => json_encode(['to' => 'enabled']), 'created_at' => now()]));
        $this->record($maker, $mcc, $slip)->assertSessionHasErrors('payslip');
        $this->assertSame('generated', $this->slipStatus($slip));

        config(['finance.payroll_payments_enabled' => true]);
        $this->record($maker, $mcc, $slip)->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->slipStatus($slip));
    }

    public function test_only_a_platform_administrator_with_the_permission_can_change_the_switch(): void
    {
        $tenant = $this->memberOf($this->makeAccount(), ['payroll.approve', 'payroll.manage'], 'accountant');
        $this->actingAs($tenant)->get('/platform/payroll-payments')->assertForbidden();
        $this->actingAs($tenant)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'let me'])->assertForbidden();

        $other = $this->platformAdmin(['platform.users.manage']);
        $this->actingAs($other)->get('/platform/payroll-payments')->assertForbidden();
        $this->actingAs($other)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'no permission'])->assertForbidden();
        $this->assertNull(app(PayrollPaymentSwitch::class)->lastChange());
    }

    public function test_every_change_is_audited_with_who_when_and_why_and_a_reason_is_required(): void
    {
        $admin = $this->platformAdmin();
        config(['finance.payroll_payments_enabled' => true]);

        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'Rehearsal passed'])->assertSessionHasNoErrors();
        $this->assertTrue(app(PayrollPaymentSwitch::class)->isEnabled());

        $on = AuditLog::query()->where('action', PayrollPaymentSwitch::ACTION)->sole();
        $this->assertSame([$admin->id, 'disabled', 'enabled', 'Rehearsal passed'], [$on->user_id, $on->changes['from'], $on->changes['to'], $on->changes['reason']]);
        $this->assertNotNull($on->created_at);

        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'again'])->assertSessionHasErrors('switch');
        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 0, 'reason' => 'Stop everything'])->assertSessionHasNoErrors();
        $this->assertFalse(app(PayrollPaymentSwitch::class)->isEnabled());
        $this->assertSame(2, AuditLog::query()->where('action', PayrollPaymentSwitch::ACTION)->count());

        $this->actingAs($admin)->get('/platform/payroll-payments')->assertOk()->assertSee('Rehearsal passed')->assertSee('Stop everything');
    }

    public function test_the_switch_cannot_be_turned_on_while_the_server_setting_is_off(): void
    {
        $admin = $this->platformAdmin();
        config(['finance.payroll_payments_enabled' => false]);

        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'try it'])->assertSessionHasErrors('switch');
        $this->assertFalse(app(PayrollPaymentSwitch::class)->platformState());
        $this->assertSame(0, AuditLog::query()->where('action', PayrollPaymentSwitch::ACTION)->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'platform.payroll_payments_switch_refused')->count());
    }

    // ------------------------------------------------------------------ separation of duties, per MCC

    public function test_separation_is_decided_independently_for_each_mcc_in_auto_mode(): void
    {
        $this->enablePayrollPayments();
        config(['finance.payroll_separation_of_duties' => 'auto']);

        [$many, $manyMaker, $manySlip] = $this->mccWithPayslip('Two Approvers MCC');
        $second = $this->memberOf($many, ['payroll.approve', 'payroll.view'], 'accountant');
        [$one, $oneMaker, $oneSlip] = $this->mccWithPayslip('One Approver MCC');

        $authority = app(PayrollAuthority::class);
        $this->assertSame([2, 1], [$authority->approverCount($many->id), $authority->approverCount($one->id)]);
        $this->assertSame([true, false], [$authority->separationApplies($many->id), $authority->separationApplies($one->id)]);

        $this->record($manyMaker, $many, $manySlip)->assertSessionHasErrors('payslip');
        $this->assertSame('generated', $this->slipStatus($manySlip));
        $this->record($second, $many, $manySlip)->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->slipStatus($manySlip));

        $this->record($oneMaker, $one, $oneSlip)->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->slipStatus($oneSlip), 'a single-approver MCC is never blocked');
    }

    public function test_one_accountant_of_several_mccs_has_independent_permissions_in_each(): void
    {
        $this->enablePayrollPayments();
        config(['finance.payroll_separation_of_duties' => 'auto']);

        [$a, $aMaker, $aSlip] = $this->mccWithPayslip('Shared Accountant A');
        [$b, $bMaker, $bSlip] = $this->mccWithPayslip('Shared Accountant B');
        [$c, , $cSlip] = $this->mccWithPayslip('Shared Accountant C');
        $shared = $this->makeUser(['email' => 'shared.accountant@example.test']);
        $role = $this->makeRole('accountant', ['payroll.approve', 'payroll.view']);
        $this->enroll($shared, $a, $role);
        $this->enroll($shared, $b, $role);

        $this->record($shared, $a, $aSlip)->assertSessionHasNoErrors();
        $this->record($shared, $b, $bSlip)->assertSessionHasNoErrors();
        $this->assertSame(['paid', 'paid'], [$this->slipStatus($aSlip), $this->slipStatus($bSlip)]);
        $this->record($shared, $c, $cSlip)->assertRedirect(route('account.select'));
        $this->assertSame('generated', $this->slipStatus($cSlip), 'no authority in an MCC they do not belong to');
        $this->assertNotNull($aMaker->id.$bMaker->id);
    }

    public function test_the_generator_who_is_also_an_accountant_is_blocked_only_where_a_second_approver_exists(): void
    {
        $this->enablePayrollPayments();
        config(['finance.payroll_separation_of_duties' => 'auto']);

        [$a, $maker, $slipA] = $this->mccWithPayslip('Maker Accountant A');
        $this->memberOf($a, ['payroll.approve', 'payroll.view'], 'accountant');
        [$b, $solo, $slipB] = $this->mccWithPayslip('Maker Accountant B');

        $this->record($maker, $a, $slipA)->assertSessionHasErrors('payslip');
        $this->record($solo, $b, $slipB)->assertSessionHasNoErrors();
    }

    public function test_always_off_and_the_earlier_boolean_flag_behave_as_documented(): void
    {
        $this->enablePayrollPayments();
        [$one, $oneMaker, $oneSlip] = $this->mccWithPayslip('Modes MCC');

        config(['finance.payroll_separation_of_duties' => 'always']);
        $this->assertTrue(app(PayrollAuthority::class)->separationApplies($one->id));
        $this->record($oneMaker, $one, $oneSlip)->assertSessionHasErrors('payslip');

        config(['finance.payroll_separation_of_duties' => true]);
        $this->assertSame('always', app(PayrollAuthority::class)->mode());
        config(['finance.payroll_separation_of_duties' => false]);
        $this->assertSame('off', app(PayrollAuthority::class)->mode());
        $this->record($oneMaker, $one, $oneSlip)->assertSessionHasNoErrors();
    }

    public function test_inactive_members_do_not_count_as_a_second_approver(): void
    {
        config(['finance.payroll_separation_of_duties' => 'auto']);
        [$mcc] = $this->mccWithPayslip('Inactive Approver MCC');
        $second = $this->memberOf($mcc, ['payroll.approve'], 'accountant');
        $this->assertTrue(app(PayrollAuthority::class)->separationApplies($mcc->id));

        DB::table('user_accounts')->where('user_id', $second->id)->where('account_id', $mcc->id)->update(['status' => 'inactive']);
        $this->assertSame(1, app(PayrollAuthority::class)->approverCount($mcc->id));
        $this->assertFalse(app(PayrollAuthority::class)->separationApplies($mcc->id));
    }

    // ------------------------------------------------------------------ nothing is paid or rewritten by this change

    public function test_switching_and_refused_attempts_never_mark_a_payslip_paid_or_change_payroll_records(): void
    {
        [$mcc, $maker, $slip] = $this->mccWithPayslip('Preservation MCC');
        $before = $this->unscoped(fn () => DB::table('payroll_payslips')->orderBy('id')->get()->toArray());
        $admin = $this->platformAdmin();
        config(['finance.payroll_payments_enabled' => true]);

        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 1, 'reason' => 'check it'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/platform/payroll-payments', ['enable' => 0, 'reason' => 'switch back'])->assertSessionHasNoErrors();
        $this->record($maker, $mcc, $slip)->assertSessionHasErrors('payslip');

        $this->assertEquals($before, $this->unscoped(fn () => DB::table('payroll_payslips')->orderBy('id')->get()->toArray()));
        $this->assertSame(0, DB::table('payroll_payslips')->where('status', 'paid')->count());
    }

    public function test_data_health_lists_an_mcc_with_a_single_payroll_approver_until_a_second_one_exists(): void
    {
        [$mcc] = $this->mccWithPayslip('Single Approver MCC');
        $health = fn () => app(DataHealthService::class)->summary()['payrollSingleApprover'];

        $this->assertTrue($health()->contains('id', $mcc->id));
        $this->memberOf($mcc, ['payroll.approve'], 'accountant');
        $this->assertFalse($health()->contains('id', $mcc->id));
    }
}
