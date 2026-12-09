<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Services\Reports\PlatformKpiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * The platform month overview: aggregates only, the business figures behind their own permission, test/demo accounts left out.
 */
class PlatformKpiTest extends TestCase
{
    use BuildsDairyData;
    use BuildsFarmData;
    use RefreshDatabase;

    private Account $mcc;

    private Account $farm;

    private $recorder;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->recorder] = $this->dairyParty('Alpha MCC', ['view_sales']);
        DB::table('users')->where('id', $this->recorder->id)->update(['account_type' => 'mcc']);
        [$this->farm, $farmUser] = $this->dairyParty('Beta Farm', ['view_sales']);
        DB::table('users')->where('id', $farmUser->id)->update(['account_type' => 'farmer']);
        $this->relate($this->mcc, $this->farm);
        DB::table('accounts')->update(['created_at' => '2025-01-01 00:00:00']);
    }

    private function sale(string $status, string $litres, string $when, ?Account $customer = null, string $price = '400.00')
    {
        return $this->saleBetween($this->farm, $customer ?? $this->mcc, $this->recorder, ['status' => $status, 'quantity' => $litres, 'unit_price' => $price, 'sale_at' => $when]);
    }

    private function cards(string $month, bool $business = true): array
    {
        return collect(app(PlatformKpiService::class)->cards($month, $business))->keyBy('key')->all();
    }

    private function platform(array $codes)
    {
        $user = $this->platformUser($codes);

        return [$user, Account::query()->where('type', 'admin')->latest('created_at')->firstOrFail()];
    }

    public function test_the_month_figures_and_their_change_against_the_prior_month(): void
    {
        $this->sale('accepted', '100.00', '2026-03-05 08:00:00');
        $this->sale('accepted', '50.00', '2026-03-06 08:00:00');
        $this->sale('rejected', '10.00', '2026-03-07 08:00:00');
        $this->sale('accepted', '100.00', '2026-02-10 08:00:00');
        $this->sale('pending', '999.00', '2026-03-08 08:00:00'); // not counted
        $this->sale('accepted', '777.00', '1901-03-08 08:00:00'); // impossible date: not in any month

        $c = $this->cards('2026-03');

        $this->assertSame('150 L', $c['litres']['value']);
        $this->assertSame('+50.0%', trim(explode(' ', $c['litres']['trend']['text'])[0]));
        $this->assertSame('success', $c['litres']['trend']['tone']);
        $this->assertSame('6.25%', $c['rejection']['value']);
        $this->assertSame('60.0K RWF', $c['payments']['value'], '(100 + 50) litres x 400');
        $this->assertSame('1', $c['mccs']['value']);
    }

    public function test_loans_outstanding_are_taken_as_of_the_end_of_the_month(): void
    {
        $loan = (string) Str::uuid();
        DB::table('loans')->insert(['id' => $loan, 'lender_account_id' => $this->mcc->id, 'borrower_type' => 'supplier', 'borrower_account_id' => $this->farm->id, 'principal' => '1000.00', 'amount_repaid' => '400.00', 'currency' => 'RWF', 'status' => 'active', 'disbursement_date' => '2026-01-10', 'updated_at' => now()]);
        DB::table('loan_repayments')->insert(['id' => (string) Str::uuid(), 'loan_id' => $loan, 'amount' => '400.00', 'repayment_date' => '2026-02-20']);

        $this->assertSame('600 RWF', $this->cards('2026-03')['loans']['value']);
        $this->assertSame('1.0K RWF', $this->cards('2026-01')['loans']['value'], 'before the repayment');
        $this->assertSame('0 RWF', $this->cards('2025-12')['loans']['value'], 'before the loan');
    }

    public function test_test_and_demo_accounts_are_left_out(): void
    {
        $demo = $this->makeAccount(['name' => 'Demo Dairy Farm', 'code' => 'DEMO-FARM']);
        $this->sale('accepted', '500.00', '2026-03-05 08:00:00', $demo);
        $this->sale('accepted', '20.00', '2026-03-05 09:00:00');

        $this->assertSame('20 L', $this->cards('2026-03')['litres']['value']);
        $this->assertSame('2026-03', app(PlatformKpiService::class)->defaultMonth());
    }

    public function test_the_dashboard_shows_the_overview_with_the_month_picker(): void
    {
        $this->sale('accepted', '100.00', '2026-03-05 08:00:00');
        [$admin, $platform] = $this->platform(['platform.accounts.view', 'platform.analytics.view']);

        $this->inAccount($admin, $platform)->get('/platform/dashboard?month=2026-03')->assertOk()
            ->assertSee(__('dashboard.pkpi.mccs'))->assertSee(__('dashboard.pkpi.users'))->assertSee(__('dashboard.pkpi.litres'))->assertSee(__('dashboard.pkpi.rejection'))->assertSee(__('dashboard.pkpi.payments'))->assertSee(__('dashboard.pkpi.loans'))
            ->assertSee('value="2026-03"', false)->assertSee('100');

        // no month, or a bad one: the latest month that has sales
        $this->inAccount($admin, $platform)->get('/platform/dashboard?month=junk')->assertOk()->assertSee('value="2026-03"', false);
        $this->inAccount($admin, $platform)->get('/platform/dashboard?month=2999-01')->assertOk()->assertSee('value="2026-03"', false);
    }

    public function test_the_business_figures_need_their_own_permission(): void
    {
        $this->sale('accepted', '100.00', '2026-03-05 08:00:00');
        [$admin, $platform] = $this->platform(['platform.accounts.view']);

        $this->inAccount($admin, $platform)->get('/platform/dashboard?month=2026-03')->assertOk()
            ->assertSee(__('dashboard.pkpi.mccs'))->assertSee(__('dashboard.pkpi.users'))
            ->assertDontSee(__('dashboard.pkpi.litres'))->assertDontSee(__('dashboard.pkpi.rejection'))->assertDontSee(__('dashboard.pkpi.payments'))->assertDontSee(__('dashboard.pkpi.loans'));
    }

    public function test_an_account_user_cannot_open_the_platform_overview(): void
    {
        $this->inAccount($this->recorder, $this->mcc)->get('/platform/dashboard')->assertForbidden();
    }
}
