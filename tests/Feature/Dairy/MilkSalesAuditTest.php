<?php

namespace Tests\Feature\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Crud\Definitions\MilkSaleResource;
use App\Enums\MilkSaleStatus;
use App\Models\Account;
use App\Models\MilkSale;
use App\Models\Notification;
use App\Models\PayrollPayslip;
use App\Models\User;
use App\Services\Dairy\MilkSaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/** An end-to-end audit of the milk sales module: money, lifecycle, lists, notifications and payroll interplay. */
class MilkSalesAuditTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    private Account $farm;

    private User $farmUser;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', array_merge(self::MCC_CODES, ['payroll.manage', 'payroll.approve']));
        [$this->farm, $this->farmUser] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        $this->relate($this->mcc, $this->farm, '450.00');
    }

    private function sale(array $o = []): MilkSale
    {
        return $this->saleBetween($this->farm, $this->mcc, $this->mccUser, array_merge(['status' => 'accepted', 'sale_at' => now()->subHour()], $o));
    }

    private function asMcc(string $url)
    {
        return $this->inAccount($this->mccUser, $this->mcc)->get($url);
    }

    private function pay(MilkSale $s, string $amount, string $ref = '')
    {
        return $this->inAccount($this->mccUser, $this->mcc)->post("/milk-sales/{$s->id}/payments", ['amount' => $amount, 'method' => 'cash', 'reference' => $ref]);
    }

    private function move(MilkSale $s, string $to, string $reason = 'because', ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $account ?? $this->mcc)->post("/milk-sales/{$s->id}/transition", ['to' => $to, 'reason' => $reason]);
    }

    // ------------------------------------------------------------------ money

    public function test_a_sales_total_is_rounded_half_up_the_same_way_everywhere(): void
    {
        $sale = $this->sale(['quantity' => '10.55', 'unit_price' => '1.05']); // 11.0775 -> 11.08

        $this->assertSame('11.08', MilkSale::lineTotal('10.55', '1.05'));
        $this->assertSame('11.08', $this->unscoped(fn () => DB::table('milk_sales')->selectRaw(MilkSale::TOTAL_SQL.' as t')->where('id', $sale->id)->value('t')));
        $this->asMcc("/milk-sales/{$sale->id}")->assertOk()->assertSee('11.08');
        $this->asMcc('/milk-sales?direction=bought')->assertSee('11.08');

        $this->pay($sale, '11.09')->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_outstanding')]);
        $this->pay($sale, '11.08')->assertSessionHasNoErrors();
        $this->assertSame(['11.08', 'paid'], $this->unscoped(fn () => [$sale->fresh()->amount_paid, $sale->fresh()->payment_status]));
    }

    public function test_sql_and_php_totals_agree_for_many_amounts(): void
    {
        mt_srand(7);

        foreach (range(1, 40) as $i) {
            $q = number_format(mt_rand(1, 99999) / 100, 2, '.', '');
            $p = number_format(mt_rand(0, 99999) / 100, 2, '.', '');
            $sql = DB::selectOne('select round(?::numeric * ?::numeric, 2) as t', [$q, $p])->t;

            $this->assertSame(number_format((float) $sql, 2, '.', ''), MilkSale::lineTotal($q, $p), "{$q} x {$p}");
        }
    }

    public function test_payroll_pays_the_same_rounded_total_that_the_sale_shows(): void
    {
        $this->sale(['quantity' => '10.55', 'unit_price' => '1.05', 'sale_at' => now()->subDays(2)]);

        $this->inAccount($this->mccUser, $this->mcc)->post('/payroll-runs/generate', ['period_start' => now()->subDays(5)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        $this->assertSame('11.08', $this->unscoped(fn () => PayrollPayslip::query()->sole()->gross_amount));
    }

    public function test_partial_payments_show_as_partly_paid_and_the_balance_follows(): void
    {
        $sale = $this->sale(['quantity' => '100', 'unit_price' => '450']); // 45,000.00
        $this->pay($sale, '10000', 'REF-1')->assertSessionHasNoErrors();

        $this->assertSame('unpaid', $this->unscoped(fn () => $sale->fresh()->payment_status), 'the stored vocabulary stays unpaid|paid');
        $this->asMcc('/milk-sales?direction=bought')->assertSee('Partly paid')->assertSee('35000.00');
        $this->asMcc("/milk-sales/{$sale->id}")->assertSee('35,000.00');
        $this->asMcc('/supplier-relationships')->assertSee('35000.00'); // the supplier balance agrees

        $this->pay($sale, '10000', 'REF-1')->assertSessionHasErrors('reference');
        $this->pay($sale, '35000.01')->assertSessionHasErrors('amount');
        $this->pay($sale, '35000')->assertSessionHasNoErrors();
        $this->asMcc('/milk-sales?direction=bought')->assertSee('Paid')->assertDontSee('Partly paid');
    }

    // ------------------------------------------------------------------ lists

    public function test_the_list_shows_the_other_account_and_the_direction_with_tabs_and_hides_deleted_sales(): void
    {
        [$buyer] = $this->dairyParty('Kigali Dairy Shop', self::FARMER_CODES);
        $this->relate($buyer, $this->mcc, '700.00');
        $bought = $this->sale();
        $sold = $this->saleBetween($this->mcc, $buyer, $this->mccUser, ['status' => 'accepted', 'sale_at' => now()->subHour(), 'unit_price' => '700']);
        $gone = $this->sale(['status' => 'deleted', 'quantity' => '777.00']);

        // a collection centre keeps its sales and its collection on separate pages, with no tabs
        $sales = $this->asMcc('/milk-sales')->assertOk()->getContent();
        $this->assertStringContainsString('Kigali Dairy Shop', $sales);
        $this->assertStringNotContainsString('>'.__('resources.milk-sales.fields.sale_direction').'<', $sales, 'a single-direction page has no direction column');
        $this->assertStringNotContainsString(__('resources.milk-sales.fields.notes').'</th>', $sales, 'notes stay on the detail page');
        $this->assertStringNotContainsString('Farmer Alice', $sales);
        $this->assertStringNotContainsString('aria-label="'.__('dairy.sale.tabs_label').'"', $sales);

        $collection = $this->asMcc('/milk-sales?direction=bought')->assertOk()->getContent();
        $this->assertStringContainsString('Farmer Alice', $collection);
        $this->assertStringNotContainsString('Kigali Dairy Shop', $collection);
        $this->assertStringNotContainsString('777.00', $collection, 'soft-deleted sales are not listed');

        // a direction other than "bought" is read as sales
        $this->asMcc('/milk-sales?direction=sold')->assertSee('Kigali Dairy Shop')->assertDontSee('Farmer Alice');
        $this->assertNotNull($bought->id.$sold->id);
    }

    public function test_third_parties_see_neither_rows_nor_counts(): void
    {
        $this->sale();
        [$other, $otherUser] = $this->dairyParty('Stranger', ['view_sales']);

        $html = $this->inAccount($otherUser, $other)->get('/milk-sales')->assertOk()->assertDontSee('Farmer Alice')->getContent();
        $this->assertMatchesRegularExpression('/All\s*<span[^>]*>0<\/span>/', $html);
    }

    // ------------------------------------------------------------------ lifecycle, notifications

    public function test_the_whole_lifecycle_with_notifications_to_the_other_party_only(): void
    {
        $this->inAccount($this->farmUser, $this->farm)->post('/milk-sales', ['supplier_account_id' => $this->farm->id, 'customer_account_id' => $this->mcc->id, 'quantity' => '100', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $sale = $this->unscoped(fn () => MilkSale::query()->sole());
        $count = fn (User $u) => $this->unscoped(fn () => Notification::withoutGlobalScopes()->where('user_id', $u->id)->count());

        $this->assertSame([1, 0], [$count($this->mccUser), $count($this->farmUser)], 'the customer is told about a new sale; the author is not');
        $this->move($sale, 'accepted', '')->assertSessionHasNoErrors();
        $this->assertSame(1, $count($this->farmUser), 'the supplier is told it was accepted');
        $this->pay($sale, '20000')->assertSessionHasNoErrors();
        $this->assertSame(2, $count($this->farmUser), 'and about the payment');

        $texts = $this->unscoped(fn () => Notification::withoutGlobalScopes()->whereIn('user_id', [$this->mccUser->id, $this->farmUser->id])->get(['title', 'message'])->map(fn ($n) => $n->title.' '.$n->message)->implode(' '));
        foreach (['Farmer Alice', 'Nyagatare', '20000', '45000'] as $leak) {
            $this->assertStringNotContainsString($leak, $texts, 'notifications carry no names or amounts');
        }
        $this->inAccount($this->mccUser, $this->mcc)->get('/notifications')->assertSee('New milk sale');
    }

    public function test_the_customer_sees_a_dashboard_alert_for_sales_waiting_for_acceptance(): void
    {
        $this->saleBetween($this->farm, $this->mcc, $this->farmUser, ['status' => 'pending', 'sale_at' => now()->subHour()]);

        $this->asMcc('/')->assertOk()->assertSee('1 milk sale(s) waiting for your acceptance');
        $this->inAccount($this->farmUser, $this->farm)->get('/')->assertDontSee('waiting for your acceptance'); // the supplier is not the one deciding
    }

    // ------------------------------------------------------------------ concurrency and payroll

    public function test_an_edit_that_loses_the_race_against_an_acceptance_is_refused(): void
    {
        $pending = $this->saleBetween($this->farm, $this->mcc, $this->farmUser, ['status' => 'pending', 'sale_at' => now()->subHour(), 'quantity' => '100']);
        $stale = $this->unscoped(fn () => MilkSale::query()->findOrFail($pending->id)); // read while still pending

        $this->inAccount($this->mccUser, $this->mcc);
        app(ActiveAccountContext::class)->runAs($this->mcc->id, fn () => app(MilkSaleService::class)->transition($pending, MilkSaleStatus::Accepted, $this->mccUser));
        $this->assertSame(MilkSaleStatus::Pending, $stale->status, 'the in-memory copy is stale');

        $this->expectException(ValidationException::class);
        app(ActiveAccountContext::class)->runAs($this->farm->id, fn () => app(MilkSaleService::class)->update(app(MilkSaleResource::class), $stale, ['quantity' => '1.00'], $this->farmUser));
    }

    public function test_a_sale_that_is_already_in_a_payslip_cannot_be_cancelled(): void
    {
        $inRun = $this->sale(['sale_at' => now()->subDays(2)]);
        $outside = $this->sale(['sale_at' => now()->subDays(40)]);
        $this->inAccount($this->mccUser, $this->mcc)->post('/payroll-runs/generate', ['period_start' => now()->subDays(5)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        $this->move($inRun, 'cancelled', 'wrong entry')->assertSessionHasErrors(['status' => __('resources.errors.sale_in_payroll')]);
        $this->assertSame('accepted', $this->unscoped(fn () => $inRun->fresh()->status->value));
        $this->asMcc("/milk-sales/{$inRun->id}")->assertOk()->assertDontSee('value="cancelled"', false);

        $this->move($outside, 'cancelled', 'wrong entry')->assertSessionHasNoErrors(); // outside any payslip: still possible
    }

    // ------------------------------------------------------------------ pages

    public function test_the_pages_render_in_kinyarwanda_and_the_supplier_cannot_decide_or_pay(): void
    {
        $pending = $this->saleBetween($this->farm, $this->mcc, $this->farmUser, ['status' => 'pending', 'sale_at' => now()->subHour()]);

        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/milk-sales')->assertOk()->assertSee(__('dairy.sale.tab_collection', [], 'rw'));
        $this->move($pending, 'accepted', '', $this->farmUser, $this->farm)->assertSessionHasErrors('status');
        $this->assertSame('pending', $this->unscoped(fn () => $pending->fresh()->status->value));
        $accepted = $this->sale();
        $this->inAccount($this->farmUser, $this->farm)->post("/milk-sales/{$accepted->id}/payments", ['amount' => '1', 'method' => 'cash'])->assertForbidden();
    }
}
