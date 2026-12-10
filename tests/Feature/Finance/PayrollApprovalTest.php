<?php

namespace Tests\Feature\Finance;

use App\Authorization\PermissionService;
use App\Authorization\RoleAssignmentDenied;
use App\Authorization\RoleAssignmentService;
use App\Models\PayrollPayslip;
use App\Models\PlatformRole;
use Database\Seeders\RolePermissionGrantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

/**
 * The payroll approval workflow is prepared but disabled (config finance.payroll_separation_of_duties). These tests pin both the
 * default behaviour (unchanged) and the prepared one, and record today's role rules so the proposal can be judged against facts.
 */
class PayrollApprovalTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private array $w;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePayrollPayments();
        [$mcc, $maker] = $this->dairyParty('Pay MCC', ['payroll.manage', 'payroll.approve', 'view_sales', 'view_suppliers']);
        $checker = $this->memberOf($mcc, ['payroll.view', 'payroll.approve', 'view_sales'], 'checker');
        [$farm] = $this->dairyParty('Farm', ['payroll.view', 'view_sales']);
        $this->relate($mcc, $farm);
        $this->saleBetween($farm, $mcc, $maker, ['quantity' => '100.00', 'unit_price' => '400.00', 'status' => 'accepted', 'sale_at' => now()->subDays(5)]);
        $this->w = compact('mcc', 'maker', 'checker', 'farm');
    }

    private function generate(): PayrollPayslip
    {
        $this->inAccount($this->w['maker'], $this->w['mcc'])->post('/payroll-runs/generate', ['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        return $this->unscoped(fn () => PayrollPayslip::query()->where('supplier_account_id', $this->w['farm']->id)->firstOrFail());
    }

    private function pay(PayrollPayslip $slip, string $who)
    {
        return $this->inAccount($this->w[$who], $this->w['mcc'])->post("/payslips/{$slip->id}/pay");
    }

    public function test_with_separation_off_the_person_who_generated_the_run_can_pay_it_as_before(): void
    {
        config(['finance.payroll_separation_of_duties' => 'off']);
        $slip = $this->generate();

        $this->pay($slip, 'maker')->assertSessionHasNoErrors();

        $this->assertSame('paid', $this->unscoped(fn () => $slip->fresh()->status));
    }

    public function test_when_enabled_a_second_approver_must_pay_and_the_maker_is_refused(): void
    {
        config(['finance.payroll_separation_of_duties' => true]);
        $slip = $this->generate();

        $this->pay($slip, 'maker')->assertSessionHasErrors('payslip');
        $this->assertSame('generated', $this->unscoped(fn () => $slip->fresh()->status));

        $this->pay($slip, 'checker')->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->unscoped(fn () => $slip->fresh()->status));
    }

    public function test_the_approval_permission_is_still_required_when_enabled(): void
    {
        config(['finance.payroll_separation_of_duties' => true]);
        $slip = $this->generate();
        $viewer = $this->memberOf($this->w['mcc'], ['payroll.view'], 'viewer');

        $this->inAccount($viewer, $this->w['mcc'])->post("/payslips/{$slip->id}/pay")->assertForbidden();
    }

    public function test_today_an_admin_cannot_appoint_an_accountant_because_the_accountant_holds_more_than_the_admin(): void
    {
        foreach (['admin', 'accountant'] as $slug) {
            PlatformRole::query()->forceCreate(['slug' => $slug, 'name' => ucfirst($slug), 'is_active' => true, 'is_assignable' => true]);
        }

        $this->seed(RolePermissionGrantSeeder::class);
        $permissions = app(PermissionService::class);
        $admin = PlatformRole::query()->where('slug', 'admin')->firstOrFail();
        $accountant = PlatformRole::query()->where('slug', 'accountant')->firstOrFail();

        $missing = array_diff($permissions->accountPermissionsOfRole($accountant->id), $permissions->accountPermissionsOfRole($admin->id));
        $this->assertContains('payroll.approve', $missing);

        try {
            app(RoleAssignmentService::class)->assertGrantable($accountant, $permissions->accountPermissionsOfRole($admin->id));
            $this->fail('an admin must not be able to grant the accountant role');
        } catch (RoleAssignmentDenied $e) {
            $this->assertSame('privilege_escalation', $e->reason);
        }
    }
}
