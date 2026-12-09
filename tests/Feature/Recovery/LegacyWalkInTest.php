<?php

namespace Tests\Feature\Recovery;

use App\Models\Account;
use App\Models\MilkSale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/**
 * The legacy walk-in convention ("System" placeholder account of a verified account) is shown as Legacy and left out of the attention
 * count; everything else that looks unusual still needs attention. Counts are per page and use the rules of the list.
 */
class LegacyWalkInTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $user;

    private Account $system;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->user] = $this->dairyParty('Walk-in MCC', ['mcc_view_operations', 'view_sales', 'create_sales', 'view_suppliers']);
        $this->system = $this->makeAccount(['name' => 'System']);
        config(['legacy_walk_in.accounts' => [$this->mcc->id => 'Walk-in MCC']]);
    }

    private function flag(MilkSale $sale): ?string
    {
        return $this->unscoped(fn () => MilkSale::query()->whereKey($sale->id)->selectRaw(MilkSale::reviewSql().' as review')->value('review'));
    }

    private function legacy(Account $supplier, Account $customer, array $o = []): MilkSale
    {
        $sale = $this->saleBetween($supplier, $customer, $this->user, array_merge(['status' => 'accepted', 'quantity' => (string) random_int(10, 900).'.00', 'sale_at' => now()->subYear()], $o));
        DB::table('milk_sales')->where('id', $sale->id)->update(['legacy_id' => random_int(1000, 999999)]);

        return $sale;
    }

    public function test_only_the_documented_convention_is_legacy_and_everything_else_with_a_placeholder_still_needs_attention(): void
    {
        $this->assertSame('legacy_walk_in', $this->flag($this->legacy($this->system, $this->mcc)), 'System sells to the verified account');
        $this->assertSame('legacy_walk_in', $this->flag($this->legacy($this->mcc, $this->system)), 'the verified account sells to System');

        $live = $this->saleBetween($this->system, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '31.00']);
        $this->assertSame('placeholder_party', $this->flag($live), 'not imported from the old system (no legacy id)');

        $pending = $this->legacy($this->system, $this->mcc, ['status' => 'pending']);
        $this->assertSame('placeholder_party', $this->flag($pending), 'not accepted');

        $other = $this->makeAccount(['name' => 'Other MCC']);
        $this->assertSame('placeholder_party', $this->flag($this->legacy($this->system, $other)), 'an account that was never verified (like KOPERATIVE KOZAMGI)');

        $named = $this->makeAccount(['name' => 'System']);
        $this->memberOf($named, ['view_sales'], 'staff');
        $this->assertNotSame('legacy_walk_in', $this->flag($this->legacy($named, $this->mcc)), 'an account named System that HAS members is a real account');
    }

    public function test_duplicates_and_other_problems_win_over_legacy_and_distinct_legacy_records_are_not_duplicates(): void
    {
        // two live (no legacy id) identical System sales entered minutes apart: a probable duplicate, never "legacy"
        $at = now()->subDay()->startOfMinute();
        $first = $this->saleBetween($this->system, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '50.00', 'sale_at' => $at]);
        $second = $this->saleBetween($this->system, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '50.00', 'sale_at' => $at]);
        $this->assertSame(['duplicate_probable', 'duplicate_probable'], [$this->flag($first), $this->flag($second)]);

        // identical-looking imported rows carry different legacy ids = different records of the old system: legacy, not duplicates
        $stamp = '2025-03-01 08:00:00';
        $this->assertSame(['legacy_walk_in', 'legacy_walk_in'], [$this->flag($this->legacy($this->system, $this->mcc, ['quantity' => '60.00', 'sale_at' => $stamp])), $this->flag($this->legacy($this->system, $this->mcc, ['quantity' => '60.00', 'sale_at' => $stamp]))]);

        $cancelled = $this->legacy($this->system, $this->mcc, ['status' => 'cancelled', 'amount_paid' => '100.00', 'payment_status' => 'paid']);
        $this->assertSame('paid_not_accepted', $this->flag($cancelled));
    }

    public function test_the_badge_and_the_list_count_the_same_records_page_by_page(): void
    {
        [$farm] = $this->dairyParty('Farm', ['view_sales']);
        $this->relate($this->mcc, $farm); // the farm supplies the MCC
        [$shop] = $this->dairyParty('Shop', ['view_sales']);
        $this->relate($shop, $this->mcc); // the MCC supplies the shop
        $stranger = $this->makeAccount(['name' => 'Stranger']);

        // SALES page: 1 legacy, 1 needs attention (no relationship), 1 clean
        $this->legacy($this->mcc, $this->system);
        $this->saleBetween($this->mcc, $stranger, $this->user, ['status' => 'accepted', 'quantity' => '21.00']);
        $this->saleBetween($this->mcc, $shop, $this->user, ['status' => 'accepted', 'quantity' => '22.00']);
        // COLLECTION page: 2 legacy, 2 needs attention (a probable duplicate pair), 1 clean
        $this->legacy($this->system, $this->mcc);
        $this->legacy($this->system, $this->mcc);
        $at = now()->subDay()->startOfMinute();
        $this->saleBetween($farm, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '40.00', 'sale_at' => $at]);
        $this->saleBetween($farm, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '40.00', 'sale_at' => $at]);
        $this->saleBetween($farm, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '41.00']);

        $as = fn (string $url) => $this->inAccount($this->user, $this->mcc)->get($url);
        $json = fn (string $url) => $this->inAccount($this->user, $this->mcc)->getJson($url);

        $as('/milk-sales')->assertOk()->assertSee(__('dairy.sale.tab_review').' · 1')->assertSee(__('dairy.sale.tab_legacy').' · 1');
        $json('/milk-sales?review=1')->assertJsonCount(1, 'data');
        $json('/milk-sales?review=legacy')->assertJsonCount(1, 'data');

        $as('/milk-sales?direction=bought')->assertOk()->assertSee(__('dairy.sale.tab_review').' · 2')->assertSee(__('dairy.sale.tab_legacy').' · 2');
        $json('/milk-sales?direction=bought&review=1')->assertJsonCount(2, 'data');
        $json('/milk-sales?direction=bought&review=legacy')->assertJsonCount(2, 'data');

        // the pills keep you on the same page
        $as('/milk-sales?direction=bought')->assertSee(e(route('milk-sales.index', ['direction' => 'bought', 'review' => 1])), false)->assertSee(e(route('milk-sales.index', ['direction' => 'bought', 'review' => 'legacy'])), false);
        $as('/milk-sales')->assertSee(e(route('milk-sales.index', ['review' => 1])), false);
    }

    public function test_legacy_records_stay_visible_inspectable_and_marked_subtly(): void
    {
        $sale = $this->legacy($this->system, $this->mcc);

        $this->inAccount($this->user, $this->mcc)->get('/milk-sales?direction=bought')->assertOk()->assertSee(__('choices.review.legacy_walk_in'));
        $this->inAccount($this->user, $this->mcc)->get('/milk-sales?direction=bought&review=legacy')->assertOk()->assertSee(__('dairy.sale.legacy_note'));
        $this->inAccount($this->user, $this->mcc)->get("/milk-sales/{$sale->id}")->assertOk();
        $this->inAccount($this->user, $this->mcc)->get('/milk-sales?direction=bought')->assertDontSee(__('dairy.sale.tab_review').' ·');
    }

    public function test_a_farmer_keeps_per_tab_counts_and_the_dashboard_alert_follows_the_attention_rule(): void
    {
        $this->legacy($this->system, $this->mcc);
        $stranger = $this->makeAccount(['name' => 'Stranger']);
        $this->saleBetween($this->mcc, $stranger, $this->user, ['status' => 'accepted', 'quantity' => '23.00']); // sales page, needs attention
        $this->saleBetween($stranger, $this->mcc, $this->user, ['status' => 'accepted', 'quantity' => '24.00']); // collection page, needs attention

        $page = $this->inAccount($this->user, $this->mcc)->get('/dashboard')->assertOk();
        $page->assertSee(__('dashboard.alerts.sales_review', ['count' => 1]))->assertSee(__('dashboard.alerts.collection_review', ['count' => 1]));
        $page->assertSee(e(route('milk-sales.index', ['review' => 1, 'direction' => 'bought'])), false);

        [$farm, $farmUser] = $this->dairyParty('Pascal Farm', ['view_sales']);
        $this->saleBetween($farm, $stranger, $farmUser, ['status' => 'accepted', 'quantity' => '25.00']); // no relationship
        $this->saleBetween($stranger, $farm, $farmUser, ['status' => 'accepted', 'quantity' => '26.00']);
        $this->inAccount($farmUser, $farm)->get('/milk-sales?direction=sold')->assertOk()->assertSee(__('dairy.sale.tab_review').' · 1');
        $this->inAccount($farmUser, $farm)->get('/milk-sales')->assertOk()->assertSee(__('dairy.sale.tab_review').' · 2');
    }

    public function test_looking_at_the_lists_changes_no_sale_and_no_relationship(): void
    {
        $this->legacy($this->system, $this->mcc);
        $this->saleBetween($this->mcc, $this->makeAccount(['name' => 'Stranger']), $this->user, ['status' => 'accepted']);
        $hash = fn () => [DB::table('milk_sales')->orderBy('id')->get()->toJson(), DB::table('suppliers_customers')->orderBy('id')->get()->toJson(), DB::table('accounts')->count()];
        $before = $hash();

        foreach (['/milk-sales', '/milk-sales?review=1', '/milk-sales?review=legacy', '/milk-sales?direction=bought', '/milk-sales?direction=bought&review=1', '/dashboard'] as $url) {
            $this->inAccount($this->user, $this->mcc)->get($url)->assertOk();
        }

        $this->assertSame($before, $hash());
        $this->assertNotNull(Str::uuid());
    }
}
