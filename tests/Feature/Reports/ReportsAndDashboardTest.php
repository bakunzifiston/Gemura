<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\MilkProduction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;
use ZipArchive;

class ReportsAndDashboardTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private array $c;

    private Account $a;

    private User $acct;

    private Account $b;

    private User $acctB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->chart();
        [$this->a, $this->acct] = $this->ledgerParty('Books A');
        [$this->b, $this->acctB] = $this->ledgerParty('Books B');
    }

    private function journal(User $u, Account $acc, array $lines): void
    {
        $this->inAccount($u, $acc)->post('/journal', $this->journalPayload($lines))->assertSessionHasNoErrors();
    }

    private function bookA(): void
    {
        $this->journal($this->acct, $this->a, [[$this->c['bank']->id, '5000.00', ''], [$this->c['equity']->id, '', '5000.00']]);
        $this->journal($this->acct, $this->a, [[$this->c['cash']->id, '1000.00', ''], [$this->c['sales']->id, '', '1000.00']]);
        $this->journal($this->acct, $this->a, [[$this->c['feed']->id, '300.00', ''], [$this->c['cash']->id, '', '300.00']]);
        $this->journal($this->acctB, $this->b, [[$this->c['cash']->id, '99999.00', ''], [$this->c['sales']->id, '', '99999.00']]); // another account's books
    }

    private function visit(string $url, ?User $u = null, ?Account $acc = null)
    {
        return $this->inAccount($u ?? $this->acct, $acc ?? $this->a)->get($url);
    }

    // ------------------------------------------------------------------ financial statements

    public function test_income_statement_matches_the_ledger_and_ignores_other_accounts(): void
    {
        $this->bookA();

        $page = $this->visit('/reports/income-statement')->assertOk();
        $page->assertSee('Milk sales')->assertSee('Feed')->assertSee('1,000.00')->assertSee('300.00')->assertSee('Net income')->assertSee('700.00')->assertDontSee('99,999.00');
    }

    public function test_balance_sheet_balances_with_current_earnings_and_respects_the_as_of_date(): void
    {
        $this->bookA();

        $this->visit('/reports/balance-sheet')->assertOk()->assertSee('5,700.00')->assertSee('Current earnings')->assertSee('700.00')->assertDontSee('do not balance');
        $this->visit('/reports/balance-sheet?to='.now()->subDays(5)->format('Y-m-d'))->assertOk()->assertDontSee('5,700.00');
    }

    public function test_cash_movements_sum_the_chosen_asset_accounts_only(): void
    {
        $this->bookA();
        $ids = ['accounts' => [$this->c['cash']->id, $this->c['bank']->id]];

        $this->visit('/reports/cash-movements?'.http_build_query($ids))->assertOk()->assertSee('6,000.00')->assertSee('5,700.00')->assertSee('300.00')->assertSee('classified cash-flow');
        $this->visit('/reports/cash-movements')->assertSessionHasErrors('accounts');
        $this->visit('/reports/cash-movements?'.http_build_query(['accounts' => [$this->c['sales']->id]]))->assertSessionHasErrors('accounts'); // a revenue account is not cash
    }

    public function test_report_parameters_are_validated(): void
    {
        $this->visit('/reports/income-statement?from=junk')->assertSessionHasErrors('from');
        $this->visit('/reports/income-statement?from=2026-02-02&to=2026-01-01')->assertSessionHasErrors('to');
        $this->visit('/reports/nope')->assertNotFound();
        $this->visit('/reports/income-statement/export/pdf')->assertNotFound();
    }

    // ------------------------------------------------------------------ permissions & exports

    public function test_viewing_and_exporting_are_separate_permissions(): void
    {
        $this->bookA();
        $viewer = $this->memberOf($this->a, ['accounting.view'], 'viewer');
        $nobody = $this->memberOf($this->a, ['farms.view'], 'nobody');

        $this->visit('/reports/income-statement', $viewer)->assertOk()->assertDontSee('>CSV<', false);
        $this->visit('/reports/income-statement/export/csv', $viewer)->assertForbidden();
        $this->visit('/reports/income-statement/export/xlsx', $viewer)->assertForbidden();
        $this->visit('/reports/income-statement', $nobody)->assertForbidden();
        $this->visit('/reports', $nobody)->assertOk()->assertSee('You have no reports');
        $this->visit('/reports/income-statement/export/csv')->assertOk();
    }

    public function test_csv_export_is_complete_formula_safe_and_audited(): void
    {
        $this->bookA();
        $this->unscoped(fn () => ChartOfAccount::create(['code' => '4100', 'name' => '=HYPERLINK("http://evil.test")', 'account_type' => 'Revenue']));
        $this->journal($this->acct, $this->a, [[$this->c['cash']->id, '10.00', ''], [ChartOfAccount::query()->where('code', '4100')->value('id'), '', '10.00']]);

        $csv = $this->visit('/reports/income-statement/export/csv?from=2000-01-01')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Milk sales', $csv);
        $this->assertStringContainsString('1000.00', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString('99999', $csv);
        $log = AuditLog::query()->where('action', 'report.exported')->sole();
        $this->assertSame(['csv', $this->a->id], [$log->changes['format'], $log->changes['account_id']]);
    }

    public function test_xlsx_export_is_a_valid_workbook_with_numeric_cells(): void
    {
        $this->bookA();
        $bytes = $this->visit('/reports/income-statement/export/xlsx')->assertOk()->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $bytes);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $this->assertNotFalse($zip->getFromName($part), $part);
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse(simplexml_load_string($sheet), 'sheet is well-formed XML');
        $this->assertStringContainsString('<c t="n"><v>1000.00</v></c>', $sheet);
        $this->assertStringContainsString('Milk sales', $sheet);
        $this->assertStringNotContainsString('99999', $sheet);
        $zip->close();
        unlink($path);
    }

    // ------------------------------------------------------------------ operational reports

    public function test_milk_production_report_groups_by_month_for_the_active_account(): void
    {
        $user = $this->memberOf($this->a, ['milk_production.view', 'milk_production.export'], 'milk');
        foreach ([[$this->a, '2026-03-05', 'morning', '10.50'], [$this->a, '2026-03-06', 'morning', '4.00'], [$this->a, '2026-04-01', 'morning', '7.25'], [$this->b, '2026-03-05', 'morning', '555.00']] as [$acc, $d, $s, $q]) {
            $this->unscoped(fn () => MilkProduction::create(['account_id' => $acc->id, 'production_date' => $d, 'session' => $s, 'quantity_litres' => $q]));
        }

        $page = $this->visit('/reports/milk-production?from=2026-03-01&to=2026-04-30', $user)->assertOk();
        $page->assertSee('2026-03')->assertSee('14.50')->assertSee('2026-04')->assertSee('7.25')->assertSee('21.75')->assertDontSee('555');
        $this->visit('/reports/milk-production?from=2026-04-01', $user)->assertDontSee('2026-03');
        $this->visit('/reports/milk-production/export/csv', $user)->assertOk();
    }

    public function test_milk_sales_report_splits_sold_and_bought(): void
    {
        [$mcc, $mccUser] = $this->dairyParty('MCC', ['view_sales']);
        $this->relate($mcc, $this->a);
        $this->saleBetween($this->a, $mcc, $this->acct, ['quantity' => '100', 'unit_price' => '400', 'amount_paid' => '10000', 'sale_at' => now()]);
        $this->saleBetween($this->a, $mcc, $this->acct, ['quantity' => '1', 'unit_price' => '1', 'status' => 'pending', 'sale_at' => now()]);

        $viewer = $this->memberOf($this->a, ['view_sales'], 'sales');
        $this->visit('/reports/milk-sales', $viewer)->assertOk()->assertSee('Sold')->assertSee('40,000.00')->assertSee('30,000.00')->assertDontSee('Bought');
        $this->visit('/reports/milk-sales', $mccUser, $mcc)->assertOk()->assertSee('Bought')->assertDontSee('Sold');
    }

    public function test_inventory_and_orders_reports(): void
    {
        $user = $this->memberOf($this->a, ['view_inventory', 'orders.view'], 'inv');
        $this->unscoped(fn () => Product::create(['account_id' => $this->a->id, 'name' => 'Feed bag', 'price' => '25.00', 'stock_quantity' => 4, 'min_stock_level' => 5, 'status' => 'active']));
        $this->unscoped(fn () => Product::create(['account_id' => $this->b->id, 'name' => 'Rival item', 'price' => '9.00', 'stock_quantity' => 1, 'status' => 'active']));

        $this->visit('/reports/inventory-valuation', $user)->assertOk()->assertSee('Feed bag')->assertSee('100.00')->assertSee('Yes')->assertDontSee('Rival item')->assertSee('selling price');
        $this->visit('/reports/orders-summary', $user)->assertOk();
        $this->visit('/reports/inventory-valuation/export/csv', $user)->assertForbidden(); // view_inventory alone cannot export
    }

    public function test_payroll_summary_requires_payroll_permissions(): void
    {
        $this->visit('/reports/payroll-summary')->assertForbidden();
        $p = $this->memberOf($this->a, ['payroll.view'], 'pay');
        $this->visit('/reports/payroll-summary', $p)->assertOk();
        $this->visit('/reports/payroll-summary/export/csv', $p)->assertForbidden();
    }

    // ------------------------------------------------------------------ dashboards

    public function test_dashboard_panels_follow_permissions(): void
    {
        $this->bookA();
        $inv = $this->memberOf($this->a, ['view_inventory'], 'invonly');

        $this->visit('/dashboard', $inv)->assertOk()->assertSee('Stock value')->assertDontSee('Revenue and expenses')->assertDontSee('Milk production');
        $this->visit('/dashboard')->assertOk()->assertSee('Revenue and expenses')->assertSee('data-chart', false);
        $nobody = $this->memberOf($this->a, ['members.view'], 'nothing');
        $this->visit('/dashboard', $nobody)->assertOk()->assertSee(__('home.no_modules'))->assertDontSee('Revenue and expenses');
    }

    public function test_the_platform_dashboard_is_platform_only_and_shows_counts(): void
    {
        $staff = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($staff)->get('/platform/dashboard')->assertOk()->assertSee('Active accounts');
        $this->actingAs($this->acct)->get('/platform/dashboard')->assertForbidden();
    }

    public function test_pages_render_in_kinyarwanda(): void
    {
        $this->bookA();
        foreach (['/reports', '/reports/income-statement', '/reports/balance-sheet', '/dashboard'] as $url) {
            $this->inAccount($this->acct, $this->a)->withSession(['locale' => 'rw'])->get($url)->assertOk();
        }
    }
}
