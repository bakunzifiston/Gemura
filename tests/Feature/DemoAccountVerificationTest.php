<?php

namespace Tests\Feature;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Http\Middleware\EnsureActiveAccount;
use App\Models\Account;
use App\Models\Animal;
use App\Models\MccGateDelivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

/**
 * End-to-end verification of the three demo accounts: what each dashboard shows, which URLs each account may reach,
 * and that nothing crosses from one account to another.
 */
class DemoAccountVerificationTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private User $farmer;

    private User $mcc;

    private User $admin;

    private Account $farm;

    private Account $mccAccount;

    /** @var array<string, string> */
    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->detectEnvironment(fn () => 'local');
        (new DemoSeeder)->run();
        $this->app->detectEnvironment(fn () => 'testing'); // the seeder needs "local"; requests must run as in the test environment (CSRF off)

        $this->farmer = User::query()->where('email', 'farmer@demo.test')->firstOrFail();
        $this->mcc = User::query()->where('email', 'mcc@demo.test')->firstOrFail();
        $this->admin = User::query()->where('email', 'admin@demo.test')->firstOrFail();
        $this->farm = Account::query()->where('code', 'DEMO-FARM')->firstOrFail();
        $this->mccAccount = Account::query()->where('code', 'DEMO-MCC')->firstOrFail();
        $this->ids = $this->unscoped(fn () => [
            'animal' => Animal::query()->value('id'), 'product' => Product::query()->value('id'), 'order' => Order::query()->value('id'),
            'txn' => DB::table('accounting_transactions')->where('account_id', $this->farm->id)->value('id'),
        ]);
    }

    private function as(User $user, string $url)
    {
        $account = app(PermissionService::class)->accessibleAccounts($user)->first();

        return $this->inAccount($user, $account)->get($url);
    }

    // ------------------------------------------------------------------ dashboards

    public function test_farmer_and_mcc_dashboards_have_distinct_relevant_content(): void
    {
        $farmer = $this->as($this->farmer, '/')->assertOk();
        $farmer->assertSee('Your farm at a glance')->assertSee('Record milk')->assertSee('Active farms')->assertSee('Animals in herd')->assertSee('Milk, last 7 days')
            ->assertSee('Recent milk sales')->assertSee('Health reminders')->assertSee('My orders')
            ->assertDontSee('Record delivery')->assertDontSee('Run payroll')->assertDontSee('Orders to decide')->assertDontSee('Stock value')->assertDontSee('Milk received, 30 days');

        $mcc = $this->as($this->mcc, '/')->assertOk();
        $mcc->assertSee('Milk collection and business operations')->assertSee('Record delivery')->assertSee('Run payroll')->assertSee('Milk received, 30 days')
            ->assertSee('Active suppliers')->assertSee('Owed to suppliers')->assertSee('Orders to decide')->assertSee('Stock value')->assertSee('Low-stock products')->assertSee('Last payroll run')
            ->assertSee('Orders waiting for you')->assertSee('Top suppliers')
            ->assertDontSee('Record milk')->assertDontSee('Animals in herd')->assertDontSee('Active farms')->assertDontSee('Health reminders');
    }

    public function test_the_platform_administrator_sees_platform_administration_and_no_business_data(): void
    {
        $page = $this->as($this->admin, '/')->assertOk();
        $page->assertSee('Platform administration')->assertSee('Active accounts')->assertSee('Active users')->assertSee('Audit activity')->assertSee('Recent audit activity')->assertSee('Newest accounts')
            ->assertDontSee('Milk, last 7 days')->assertDontSee('Owed to you')->assertDontSee('Owed to suppliers')->assertDontSee('Stock value')->assertDontSee('Animals in herd')
            ->assertDontSee('Orders to decide')->assertDontSee('Last payroll run')->assertDontSee('Record milk')->assertDontSee('Record delivery')->assertDontSee('Run payroll');

        $this->as($this->admin, '/platform/dashboard')->assertOk()->assertDontSee('Stock value')->assertDontSee('Milk, last 7 days');
        $this->as($this->admin, '/platform/users')->assertOk()->assertSee('farmer@demo.test');
        $this->as($this->admin, '/platform/audit')->assertOk();
    }

    // ------------------------------------------------------------------ what each account may reach

    public function test_the_farmer_reaches_farm_and_own_delivery_pages_and_nothing_commercial_of_the_mcc(): void
    {
        foreach (['/farms', '/animals', '/milk-production', '/milk-sales', '/gate-deliveries', '/orders', '/marketplace', '/community', '/notifications'] as $url) {
            $this->as($this->farmer, $url)->assertOk();
        }

        foreach (['/products', '/inventory', '/inventory-sales', '/payroll-runs', '/payslips', '/charges', '/loans', '/wallets', '/staff-shifts', '/supplier-relationships', '/platform/users', '/platform/accounts', '/platform/audit', '/platform/species', '/platform/dashboard'] as $url) {
            $this->as($this->farmer, $url)->assertForbidden();
        }
    }

    public function test_the_mcc_reaches_collection_inventory_orders_and_payroll_but_not_farm_records(): void
    {
        foreach (['/gate-deliveries', '/manifests', '/test-results', '/staff-shifts', '/supplier-relationships', '/milk-sales', '/products', '/inventory', '/inventory-sales', '/orders', '/payroll-runs', '/payslips', '/loans', '/wallets', '/journal', '/reports/inventory-valuation', '/reports/payroll-summary'] as $url) {
            $this->as($this->mcc, $url)->assertOk();
        }

        foreach (['/farms', '/animals', '/milk-production', '/poultry', '/pigs', '/platform/users', '/platform/accounts', '/platform/audit', '/platform/onboarding', '/platform/dashboard'] as $url) {
            $this->as($this->mcc, $url)->assertForbidden();
        }
    }

    public function test_the_platform_administrator_is_blocked_from_every_business_page(): void
    {
        foreach (['/farms', '/animals', '/milk-production', '/milk-sales', '/gate-deliveries', '/manifests', '/products', '/inventory', '/orders', '/payroll-runs', '/payslips', '/loans', '/wallets', '/journal', '/ledger/trial-balance', '/members', '/reports/income-statement', '/reports/payroll-summary'] as $url) {
            $this->as($this->admin, $url)->assertForbidden();
        }
    }

    // ------------------------------------------------------------------ unauthorized direct URLs and cross-account access

    public function test_direct_urls_of_another_accounts_records_are_blocked(): void
    {
        // The MCC cannot open the farmer's animal or journal entry; the farmer cannot open the MCC's product.
        $this->as($this->mcc, "/animals/{$this->ids['animal']}")->assertNotFound();
        $this->as($this->mcc, "/journal/{$this->ids['txn']}")->assertNotFound();
        $this->as($this->farmer, "/products/{$this->ids['product']}")->assertNotFound();

        // The platform administrator reaches none of them.
        foreach (["/animals/{$this->ids['animal']}", "/products/{$this->ids['product']}", "/orders/{$this->ids['order']}", "/journal/{$this->ids['txn']}"] as $url) {
            $this->as($this->admin, $url)->assertNotFound();
        }

        // An order is a shared record: both of its parties see it, nobody else.
        $this->as($this->farmer, "/orders/{$this->ids['order']}")->assertOk();
        $this->as($this->mcc, "/orders/{$this->ids['order']}")->assertOk();
    }

    public function test_writes_against_another_accounts_records_are_refused_and_change_nothing(): void
    {
        $farmerAccount = $this->farm;
        $before = $this->unscoped(fn () => [Product::query()->find($this->ids['product'])->stock_quantity, Animal::query()->find($this->ids['animal'])->name]);

        $this->inAccount($this->farmer, $farmerAccount)->post("/products/{$this->ids['product']}/stock", ['type' => 'adjustment_in', 'quantity' => 500, 'reason' => 'cross-account attempt'])->assertNotFound();
        $this->inAccount($this->mcc, $this->mccAccount)->put("/animals/{$this->ids['animal']}", ['name' => 'Hijacked'])->assertNotFound();
        $this->inAccount($this->mcc, $this->mccAccount)->delete("/animals/{$this->ids['animal']}")->assertNotFound();
        $this->inAccount($this->admin, Account::query()->where('type', 'admin')->firstOrFail())->post("/products/{$this->ids['product']}/stock", ['type' => 'adjustment_in', 'quantity' => 1, 'reason' => 'admin attempt'])->assertNotFound();

        $this->assertSame($before, $this->unscoped(fn () => [Product::query()->find($this->ids['product'])->stock_quantity, Animal::query()->find($this->ids['animal'])->name]));
    }

    public function test_an_account_cannot_be_entered_without_a_membership(): void
    {
        // Forging the session's active account or switching to someone else's account never grants access.
        $this->actingAs($this->farmer)->withSession([EnsureActiveAccount::SESSION_KEY => $this->mccAccount->id])->get('/products')->assertRedirect(route('account.select'));
        $this->actingAs($this->farmer)->post('/account/switch', ['account_id' => $this->mccAccount->id])->assertForbidden()->assertSessionMissing(EnsureActiveAccount::SESSION_KEY);
        $this->actingAs($this->mcc)->withSession([EnsureActiveAccount::SESSION_KEY => $this->farm->id])->get('/animals')->assertRedirect(route('account.select'));
        $this->actingAs($this->admin)->post('/account/switch', ['account_id' => $this->farm->id])->assertForbidden()->assertSessionMissing(EnsureActiveAccount::SESSION_KEY);
        $this->assertSame(2, \App\Models\AuditLog::query()->where('action', 'account_switch_denied')->count(), 'both refused switches are audited');
    }

    public function test_lists_show_only_the_signed_in_accounts_rows_and_members(): void
    {
        $rival = $this->makeAccount(['name' => 'Rival Farm']);
        $rivalUser = $this->memberOf($rival, ['mcc_view_own_operations', 'farms.manage', 'animals.manage'], 'rival');
        $this->unscoped(function () use ($rival) {
            MccGateDelivery::query()->create(['mcc_account_id' => $this->mccAccount->id, 'source_type' => 'umucunda_a', 'source_account_id' => $rival->id, 'gate_volume_litres' => '777.123', 'arrived_at' => now()->subHour(), 'recorded_by_user_id' => $this->mcc->id]);
        });

        $this->as($this->mcc, '/gate-deliveries')->assertOk()->assertSee('777.123');                    // the MCC sees every delivery to its gate
        $this->as($this->farmer, '/gate-deliveries')->assertOk()->assertDontSee('777.123');             // the farmer sees only its own
        $this->inAccount($rivalUser, $rival)->get('/gate-deliveries')->assertOk()->assertSee('777.123'); // the rival sees its own...
        $this->inAccount($rivalUser, $rival)->get('/milk-sales')->assertForbidden();

        $this->as($this->farmer, '/members')->assertOk()->assertSee('farmer@demo.test')->assertDontSee('mcc@demo.test')->assertDontSee($rivalUser->email);
        $this->as($this->mcc, '/members')->assertOk()->assertSee('mcc@demo.test')->assertDontSee('farmer@demo.test');
        $this->as($this->farmer, '/animals')->assertOk()->assertSee('RW-001');
        $this->as($this->mcc, '/products')->assertOk()->assertSee('Dairy meal');
        $this->assertSame(0, app(ActiveAccountContext::class)->runAs($this->mccAccount->id, fn () => Animal::query()->count()));
    }

    public function test_reports_and_exports_stay_inside_the_account(): void
    {
        $this->as($this->farmer, '/reports/milk-production')->assertOk();
        $this->as($this->farmer, '/reports/inventory-valuation')->assertForbidden();
        $this->as($this->farmer, '/reports/payroll-summary/export/csv')->assertForbidden();
        $this->as($this->mcc, '/reports/milk-production')->assertForbidden();
        $this->as($this->mcc, '/reports/inventory-valuation')->assertOk()->assertSee('Dairy meal')->assertDontSee('RW-001');
    }
}
