<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\MilkSale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class MilkSaleFormTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    private Account $farm;

    private User $farmUser;

    private Account $shop;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', self::MCC_CODES);
        [$this->farm, $this->farmUser] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        [$this->shop] = $this->dairyParty('Kigali Dairy Shop', self::FARMER_CODES);
        $this->relate($this->mcc, $this->farm, '450.00');   // Farmer Alice supplies the MCC
        $this->relate($this->shop, $this->mcc, '700.00');   // the MCC supplies the shop
    }

    private function create(User $user, Account $account, array $o = [])
    {
        return $this->inAccount($user, $account)->post('/milk-sales/new', array_merge(['quantity' => '100', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')], $o));
    }

    public function test_the_form_asks_for_the_direction_and_the_other_account_only(): void
    {
        $html = $this->inAccount($this->mccUser, $this->mcc)->get('/milk-sales/new?direction=bought')->assertOk()
            ->assertSee('I sold milk')->assertSee('I bought milk')->assertSee('Supplier (who supplied it)')->assertSee('Farmer Alice — 450.00 RWF/L')
            ->assertDontSee('Kigali Dairy Shop')->assertDontSee('Nyagatare MCC —')->getContent();

        $this->assertStringNotContainsString('name="supplier_account_id"', $html);
        $this->assertStringNotContainsString('name="customer_account_id"', $html);
        $this->inAccount($this->mccUser, $this->mcc)->get('/milk-sales/new?direction=sold')->assertSee('Customer (who bought it)')->assertSee('Kigali Dairy Shop — 700.00 RWF/L')->assertDontSee('Farmer Alice —');
    }

    public function test_the_default_direction_follows_what_the_account_does(): void
    {
        $this->inAccount($this->farmUser, $this->farm)->get('/milk-sales/new')->assertOk()->assertSee('Customer (who bought it)')->assertSee('Nyagatare MCC — 450.00'); // a farm only sells
        [$buyer, $buyerUser] = $this->dairyParty('Pure Buyer', self::MCC_CODES);
        $this->relate($buyer, $this->farm, '400.00');
        $this->inAccount($buyerUser, $buyer)->get('/milk-sales/new')->assertSee('Supplier (who supplied it)'); // only buys
    }

    public function test_a_supplier_records_a_sale_and_its_own_account_is_filled_in(): void
    {
        $this->create($this->farmUser, $this->farm, ['direction' => 'sold', 'other_account_id' => $this->mcc->id])->assertSessionHasNoErrors();

        $sale = $this->unscoped(fn () => MilkSale::query()->sole());
        $this->assertSame([$this->farm->id, $this->mcc->id, '450.00', 'pending'], [$sale->supplier_account_id, $sale->customer_account_id, $sale->unit_price, $sale->status->value]);
    }

    public function test_a_buyer_records_a_purchase_the_other_way_round_with_its_own_price(): void
    {
        $this->create($this->mccUser, $this->mcc, ['direction' => 'bought', 'other_account_id' => $this->farm->id, 'unit_price' => '430'])->assertSessionHasNoErrors();

        $sale = $this->unscoped(fn () => MilkSale::query()->sole());
        $this->assertSame([$this->farm->id, $this->mcc->id, '430.00'], [$sale->supplier_account_id, $sale->customer_account_id, $sale->unit_price]);

        $this->create($this->mccUser, $this->mcc, ['direction' => 'sold', 'other_account_id' => $this->shop->id])->assertSessionHasNoErrors();
        $this->assertSame([$this->mcc->id, $this->shop->id, '700.00'], $this->unscoped(fn () => MilkSale::query()->latest('created_at')->first(['supplier_account_id', 'customer_account_id', 'unit_price'])->only(['supplier_account_id', 'customer_account_id', 'unit_price']) ? array_values(MilkSale::query()->latest('created_at')->first(['supplier_account_id', 'customer_account_id', 'unit_price'])->only(['supplier_account_id', 'customer_account_id', 'unit_price'])) : []));
    }

    public function test_the_other_account_must_be_a_partner_in_that_direction(): void
    {
        [$stranger] = $this->dairyParty('Stranger', self::FARMER_CODES);

        $this->create($this->mccUser, $this->mcc, ['direction' => 'bought', 'other_account_id' => $stranger->id])->assertSessionHasErrors('other_account_id');
        $this->create($this->mccUser, $this->mcc, ['direction' => 'bought', 'other_account_id' => $this->shop->id])->assertSessionHasErrors('other_account_id'); // the shop is a customer, not a supplier
        $this->create($this->mccUser, $this->mcc, ['direction' => 'sold', 'other_account_id' => $this->farm->id])->assertSessionHasErrors('other_account_id');
        $this->create($this->mccUser, $this->mcc, ['direction' => 'bought', 'other_account_id' => $this->mcc->id])->assertSessionHasErrors('other_account_id'); // never itself
        $this->create($this->mccUser, $this->mcc, ['direction' => 'sideways', 'other_account_id' => $this->farm->id])->assertSessionHasErrors('direction');
        $this->assertSame(0, $this->unscoped(fn () => MilkSale::query()->count()));
    }

    public function test_the_sale_rules_still_apply(): void
    {
        $go = fn (array $o) => $this->create($this->farmUser, $this->farm, array_merge(['direction' => 'sold', 'other_account_id' => $this->mcc->id], $o));

        $go(['quantity' => ''])->assertSessionHasErrors('quantity');
        $go(['quantity' => '0'])->assertSessionHasErrors('quantity');
        $go(['quantity' => '1.234'])->assertSessionHasErrors('quantity');
        $go(['sale_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('sale_at');
        $go(['unit_price' => '-1'])->assertSessionHasErrors('unit_price');
        $go(['milk_production_id' => (string) Str::uuid()])->assertSessionHasNoErrors(); // the link fields are gone from the form: stray values are ignored
        $go(['animal_id' => $this->animal($this->farm)->id])->assertSessionHasNoErrors(); // the animal field is gone: a stray value is ignored
        $this->assertNull($this->unscoped(fn () => MilkSale::query()->first()->animal_id));
    }

    public function test_it_needs_the_create_sales_permission_and_a_partner(): void
    {
        $viewer = $this->memberOf($this->mcc, ['view_sales'], 'viewer');
        [$loner, $lonerUser] = $this->dairyParty('Loner', ['view_sales', 'create_sales']);

        $this->inAccount($viewer, $this->mcc)->get('/milk-sales/new')->assertForbidden();
        $this->create($viewer, $this->mcc, ['direction' => 'bought', 'other_account_id' => $this->farm->id])->assertForbidden();
        $this->inAccount($lonerUser, $loner)->get('/milk-sales/new')->assertOk()->assertSee('You have no suppliers or customers yet');
    }

    public function test_the_list_button_opens_the_new_form_and_it_renders_in_kinyarwanda(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->get('/milk-sales')->assertOk()->assertSee('Record a sale')->assertSee(route('milk-sales.new'), false);
        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/milk-sales/new')->assertOk()->assertSee(__('dairy.sale_new.title', [], 'rw'));
    }

    public function test_the_form_has_no_production_gate_delivery_or_manifest_link_fields(): void
    {
        $this->inAccount($this->farmUser, $this->farm)->get('/milk-sales/new?direction=sold')->assertOk()->assertDontSee('<details', false)->assertDontSee('Production record')->assertDontSee('Manifest line')
            ->assertDontSee('name="milk_production_id"', false)->assertDontSee('name="mcc_manifest_line_id"', false);

        $this->create($this->farmUser, $this->farm, ['direction' => 'sold', 'other_account_id' => $this->mcc->id])->assertSessionHasNoErrors();
    }

    public function test_the_total_price_field_works_out_the_unit_price_and_must_agree_when_both_are_given(): void
    {
        $this->inAccount($this->farmUser, $this->farm)->get('/milk-sales/new?direction=sold')->assertOk()->assertSee('name="total_price"', false)->assertSee('Total price (RWF)');
        $base = ['direction' => 'sold', 'other_account_id' => $this->mcc->id, 'quantity' => '40'];

        $this->create($this->farmUser, $this->farm, $base + ['unit_price' => '', 'total_price' => '18000'])->assertSessionHasNoErrors();
        $this->assertSame('450.00', $this->unscoped(fn () => MilkSale::query()->latest('created_at')->first()->unit_price));

        $this->create($this->farmUser, $this->farm, $base + ['unit_price' => '450', 'total_price' => '17000'])->assertSessionHasErrors('total_price');
        $this->create($this->farmUser, $this->farm, $base + ['unit_price' => '450', 'total_price' => '18000'])->assertSessionHasNoErrors();
        $this->create($this->farmUser, $this->farm, $base + ['unit_price' => '', 'total_price' => 'abc'])->assertSessionHasErrors('total_price');
    }
}
