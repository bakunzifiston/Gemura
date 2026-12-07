<?php

namespace Tests\Feature\Dairy;

use App\Models\SupplierCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class SupplierCustomerListTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function world(): array
    {
        [$mcc, $mccUser] = $this->dairyParty('Nyagatare MCC', ['view_suppliers', 'view_customers', 'create_suppliers', 'create_customers', 'update_suppliers', 'view_sales']);
        [$farm] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        [$buyer] = $this->dairyParty('Kigali Dairy Shop', self::FARMER_CODES);
        [$stranger, $strangerUser] = $this->dairyParty('Stranger Ltd', ['view_suppliers', 'view_customers']);
        $this->relate($mcc, $farm, '450.00');   // Farmer Alice supplies the MCC
        $this->relate($buyer, $mcc, '700.00');  // the MCC supplies the shop

        return compact('mcc', 'mccUser', 'farm', 'buyer', 'stranger', 'strangerUser');
    }

    public function test_each_row_shows_the_other_account_and_what_it_is_to_you(): void
    {
        $w = $this->world();
        $html = $this->inAccount($w['mccUser'], $w['mcc'])->get('/supplier-relationships')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Farmer Alice.*?badge[^>]*>\s*Supplier\s*</s', $html);
        $this->assertMatchesRegularExpression('/Kigali Dairy Shop.*?badge[^>]*>\s*Customer\s*</s', $html);
        $this->assertStringNotContainsString('Supplier</th>', $html); // one account column, not a supplier and a customer column
        $this->assertStringContainsString('Relationship', $html);
    }

    public function test_the_same_relationship_reads_the_other_way_round_for_the_other_account(): void
    {
        $w = $this->world();
        $html = $this->inAccount($this->memberOf($w['farm'], ['view_suppliers', 'view_customers'], 'farm-view'), $w['farm'])->get('/supplier-relationships')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Nyagatare MCC.*?badge[^>]*>\s*Customer\s*</s', $html); // the MCC is the farm's customer
    }

    public function test_the_tabs_filter_and_count_suppliers_and_customers(): void
    {
        $w = $this->world();
        $as = fn (string $url) => $this->inAccount($w['mccUser'], $w['mcc'])->get($url);

        $as('/supplier-relationships')->assertSee('Farmer Alice')->assertSee('Kigali Dairy Shop')->assertSee('aria-current="page"', false);
        $as('/supplier-relationships?role=supplier')->assertSee('Farmer Alice')->assertDontSee('Kigali Dairy Shop');
        $as('/supplier-relationships?role=customer')->assertSee('Kigali Dairy Shop')->assertDontSee('Farmer Alice');
        $as('/supplier-relationships?role=nonsense')->assertSee('Farmer Alice')->assertSee('Kigali Dairy Shop');

        $html = $as('/supplier-relationships')->getContent();
        $this->assertMatchesRegularExpression('/All\s*<span[^>]*>2<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Suppliers\s*<span[^>]*>1<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Customers\s*<span[^>]*>1<\/span>/', $html);
    }

    public function test_counts_and_rows_never_include_other_accounts_relationships(): void
    {
        $w = $this->world();
        $html = $this->inAccount($w['strangerUser'], $w['stranger'])->get('/supplier-relationships')->assertOk()->assertDontSee('Farmer Alice')->assertDontSee('Kigali Dairy Shop')->getContent();

        $this->assertMatchesRegularExpression('/All\s*<span[^>]*>0<\/span>/', $html);
    }

    public function test_the_list_renders_in_kinyarwanda_with_translated_relationship_names(): void
    {
        $w = $this->world();
        $this->inAccount($w['mccUser'], $w['mcc'])->withSession(['locale' => 'rw'])->get('/supplier-relationships')->assertOk()->assertSee(__('choices.party_role.supplier', [], 'rw'))->assertSee(__('dairy.relationship.tab_suppliers', [], 'rw'));
    }

    public function test_row_actions_and_the_detail_page_still_work(): void
    {
        $w = $this->world();
        $row = $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $w['farm']->id)->sole());

        $this->inAccount($w['mccUser'], $w['mcc'])->get('/supplier-relationships')->assertSee(route('supplier-relationships.show', $row), false)->assertSee(route('supplier-relationships.details', $row), false);
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/supplier-relationships/{$row->id}")->assertOk()->assertSee('Supplier');
    }
}
