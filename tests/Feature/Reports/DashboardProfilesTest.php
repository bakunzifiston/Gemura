<?php

namespace Tests\Feature\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * A collection centre sees collection-centre cards, a farmer sees farm cards; the other kind only appears when the account really
 * has that kind of data.
 */
class DashboardProfilesTest extends TestCase
{
    use BuildsDairyData;
    use BuildsFarmData;
    use RefreshDatabase;

    private const DASHBOARD_MCC_CODES = ['mcc_view_operations', 'view_suppliers', 'view_sales', 'create_sales', 'farms.view', 'animals.view', 'poultry.view', 'pigs.view', 'milk_production.view'];

    private function buyer(string $name = 'Buyer MCC'): array
    {
        [$mcc, $user] = $this->dairyParty($name, self::DASHBOARD_MCC_CODES);
        [$farm] = $this->dairyParty($name.' Farmer', ['view_sales']);
        $this->relate($mcc, $farm);
        $this->saleBetween($farm, $mcc, $user, ['quantity' => '120.00', 'unit_price' => '400.00', 'status' => 'accepted', 'sale_at' => now()->subDays(3)]);

        return [$mcc, $user];
    }

    public function test_a_collection_centre_that_buys_milk_leads_with_purchases_and_hides_empty_farm_cards(): void
    {
        [$mcc, $user] = $this->buyer();

        $this->inAccount($user, $mcc)->get('/dashboard')->assertOk()
            ->assertSee(__('dashboard.kpi.suppliers'))->assertSee(__('dashboard.kpi.purchased_30d'))->assertSee('120')
            ->assertDontSee(__('home.kpi.farms'))->assertDontSee(__('home.kpi.animals'))->assertDontSee(__('dashboard.kpi.litres_7d'))->assertDontSee(__('dashboard.kpi.received_30d'));
    }

    public function test_gate_deliveries_bring_back_the_received_figure(): void
    {
        [$mcc, $user] = $this->buyer('Gate MCC');
        [$supplier] = $this->dairyParty('Gate Supplier', ['view_sales']);
        $this->relate($mcc, $supplier);
        $this->delivery($mcc, $supplier, $user, '80', 'direct');

        $this->inAccount($user, $mcc)->get('/dashboard')->assertOk()->assertSee(__('dashboard.kpi.received_30d'))->assertDontSee(__('dashboard.kpi.purchased_30d'));
    }

    public function test_a_farmer_sees_farm_cards_and_no_collection_centre_cards(): void
    {
        [$farm, $user] = $this->dairyParty('Pascal Farm', ['view_sales', 'farms.view', 'animals.view', 'poultry.view', 'pigs.view', 'milk_production.view']);
        $this->seedLivestock($farm);
        [$mcc] = $this->dairyParty('Their MCC', ['view_sales']);
        $this->relate($mcc, $farm);

        $this->inAccount($user, $farm)->get('/dashboard')->assertOk()
            ->assertSee(__('home.kpi.farms'))->assertSee(__('home.kpi.animals'))
            ->assertDontSee(__('dashboard.kpi.suppliers'))->assertDontSee(__('dashboard.kpi.owed_to_suppliers'))->assertDontSee(__('dashboard.kpi.received_30d'));
    }

    public function test_an_mcc_that_also_keeps_a_farm_sees_both(): void
    {
        [$mcc, $user] = $this->buyer('Mixed MCC');
        $this->seedLivestock($mcc);

        $this->inAccount($user, $mcc)->get('/dashboard')->assertOk()->assertSee(__('dashboard.kpi.suppliers'))->assertSee(__('home.kpi.farms'));
    }

    public function test_the_sidebar_of_a_collection_centre_has_no_farm_screens_unless_it_keeps_a_farm(): void
    {
        [$mcc, $user] = $this->buyer('Sidebar MCC');
        $farmScreens = [__('nav.groups.farm'), __('nav.groups.poultry'), __('nav.groups.pigs'), __('nav.milk_production')];

        $page = $this->inAccount($user, $mcc)->get('/dashboard')->assertOk()->assertSee(__('nav.milk_sales'))->assertSee(__('nav.supplier_relationships'));
        foreach ($farmScreens as $label) {
            $page->assertDontSee($label);
        }

        $this->seedLivestock($mcc);
        $page = $this->inAccount($user, $mcc)->get('/dashboard')->assertOk();
        foreach ($farmScreens as $label) {
            $page->assertSee($label);
        }
    }

    public function test_the_sidebar_of_a_farmer_still_has_the_farm_screens(): void
    {
        [$farm, $user] = $this->dairyParty('Pascal Farm', ['view_sales', 'farms.view', 'animals.view', 'milk_production.view']);
        $this->seedLivestock($farm);

        $this->inAccount($user, $farm)->get('/dashboard')->assertOk()->assertSee(__('nav.groups.farm'))->assertSee(__('nav.milk_production'));
    }

    public function test_the_collection_page_of_a_collection_centre_offers_add_collection(): void
    {
        [$mcc, $user] = $this->buyer('Collecting MCC');
        $collection = route('milk-sales.index', ['direction' => 'bought']);
        $newCollection = route('milk-sales.new', ['direction' => 'bought']);

        // sidebar entry + tab + heading + button on the collection tab
        $this->inAccount($user, $mcc)->get($collection)->assertOk()
            ->assertSee(__('nav.milk_collection'))->assertSee($collection, false)->assertSee(__('dairy.sale.tab_collection'))->assertDontSee(__('dairy.sale.tab_bought'))
            ->assertSee(__('dairy.sale_new.collection_list_title'))->assertSee(__('dairy.sale_new.collection_button'))->assertSee($newCollection, false)->assertDontSee(__('dairy.sale_new.button'));

        // the plain sales page keeps its own button (and the form opens on the selling side)
        $this->inAccount($user, $mcc)->get('/milk-sales')->assertOk()->assertSee(__('dairy.sale_new.button'))->assertSee(route('milk-sales.new', ['direction' => 'sold']), false)->assertDontSee(__('dairy.sale_new.collection_button'));

        // the form opens as "Add a milk collection" with the supplier side preselected
        $this->inAccount($user, $mcc)->get($newCollection)->assertOk()->assertSee(__('dairy.sale_new.collection_title'))->assertSee(__('dairy.sale_new.other_bought'));
    }

    public function test_only_the_collection_entry_is_highlighted_on_the_collection_tab(): void
    {
        [$mcc, $user] = $this->buyer('Highlight MCC');
        $url = route('milk-sales.index', ['direction' => 'bought']);
        $active = function (string $page): array {
            preg_match_all('#<a href="([^"]+)"[^>]*\\s+class="nav-item group (nav-item-active)?"#s', $page, $m, PREG_SET_ORDER);

            return array_values(array_filter(array_map(fn ($x) => ($x[2] ?? '') === 'nav-item-active' ? $x[1] : null, $m), fn ($u) => $u && str_contains($u, '/milk-sales')));
        };

        $this->assertSame([$url], $active($this->inAccount($user, $mcc)->get($url)->getContent()));
        $this->assertSame([route('milk-sales.index')], $active($this->inAccount($user, $mcc)->get('/milk-sales')->getContent()));
    }

    public function test_a_farmer_keeps_bought_and_gets_no_collection_entry(): void
    {
        [$farm, $user] = $this->dairyParty('Pascal Farm', ['view_sales', 'create_sales', 'farms.view']);
        [$mcc] = $this->dairyParty('Their MCC', ['view_sales']);
        $this->relate($farm, $mcc);
        $this->saleBetween($mcc, $farm, $user, ['status' => 'accepted']);

        $this->inAccount($user, $farm)->get('/milk-sales')->assertOk()->assertSee(__('dairy.sale.tab_bought'))->assertSee(__('dairy.sale_new.button'))->assertDontSee(__('dairy.sale_new.collection_button'));
    }
}
