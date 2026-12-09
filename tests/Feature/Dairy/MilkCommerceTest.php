<?php

namespace Tests\Feature\Dairy;

use App\Models\AuditLog;
use App\Models\MilkProduction;
use App\Models\MilkRejectionReason;
use App\Models\MilkSale;
use App\Models\SupplierCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class MilkCommerceTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function world(): array
    {
        [$mcc, $mccUser] = $this->dairyParty('Nyagatare MCC', self::MCC_CODES);
        [$farm, $farmUser] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        [$other, $otherUser] = $this->dairyParty('Stranger', self::FARMER_CODES);
        $this->relate($mcc, $farm);

        return compact('mcc', 'mccUser', 'farm', 'farmUser', 'other', 'otherUser');
    }

    // ---------------------------------------------------------------- production

    public function test_milk_production_rules(): void
    {
        [$account, $user] = $this->dairyParty('F', self::FARMER_CODES);
        $cow = $this->animal($account);
        $bull = $this->animal($account, ['gender' => 'male']);
        $base = ['production_date' => '2026-05-01', 'session' => 'morning', 'quantity_litres' => '12.50', 'animal_id' => $cow->id];

        $this->postAs($user, $account, 'milk-production', $base)->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'milk-production', $base)->assertSessionHasErrors(['session' => __('resources.errors.duplicate_record')]);
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['session' => 'evening']))->assertSessionHasNoErrors();
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['animal_id' => $bull->id, 'session' => 'night']))->assertSessionHasErrors('animal_id');
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['production_date' => '2021-01-01', 'session' => 'night']))->assertSessionHasErrors('production_date');
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['production_date' => now()->addDay()->format('Y-m-d'), 'session' => 'night']))->assertSessionHasErrors('production_date');
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['session' => 'brunch']))->assertSessionHasErrors('session');
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['quantity_litres' => '0']))->assertSessionHasErrors('quantity_litres');
        $this->postAs($user, $account, 'milk-production', array_merge($base, ['quantity_litres' => '12.345', 'session' => 'night']))->assertSessionHasErrors('quantity_litres');
        $this->postAs($user, $account, 'milk-production', ['production_date' => '2026-05-01', 'session' => 'morning', 'quantity_litres' => '80'])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->unscoped(fn () => MilkProduction::query()->count()));
    }

    public function test_milk_production_is_private_to_its_account(): void
    {
        $w = $this->world();
        $this->postAs($w['farmUser'], $w['farm'], 'milk-production', ['production_date' => '2026-05-01', 'session' => 'morning', 'quantity_litres' => '10']);
        $id = $this->unscoped(fn () => MilkProduction::query()->sole()->id);

        $this->inAccount($w['otherUser'], $w['other'])->get("/milk-production/{$id}")->assertNotFound();
        $this->inAccount($w['mccUser'], $w['mcc'])->get('/milk-production')->assertForbidden();
    }

    // ------------------------------------------------------------- relationships

    public function test_the_buyer_registers_suppliers_and_agrees_the_price(): void
    {
        [$mcc, $mccUser] = $this->dairyParty('MCC', self::MCC_CODES);
        [$farm] = $this->dairyParty('Farm', self::FARMER_CODES);
        $this->unscoped(fn () => SupplierCustomer::query()->delete());

        // The old free-form create form no longer exists; a supplier is added through the find-and-add flow (see RelationshipAddTest).
        $this->postAs($mccUser, $mcc, 'supplier-relationships', ['supplier_account_id' => $farm->id, 'price_per_liter' => '450', 'relationship_status' => 'active'])->assertNotFound();
        $this->inAccount($mccUser, $mcc)->post('/supplier-relationships/add', ['account_id' => $farm->id, 'direction' => 'supplier', 'price_per_liter' => '450'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->unscoped(fn () => SupplierCustomer::query()->count()));
    }

    public function test_relationship_lifecycle_price_balance_and_visibility(): void
    {
        $w = $this->world();
        $rel = $this->unscoped(fn () => SupplierCustomer::query()->sole());

        // The supplier sees the relationship but cannot change the price.
        $this->inAccount($w['farmUser'], $w['farm'])->get("/supplier-relationships/{$rel->id}")->assertOk();
        $this->put("/supplier-relationships/{$rel->id}", ['price_per_liter' => '999', 'relationship_status' => 'active'])->assertForbidden();
        // Even with an update permission, only the buying side may change the agreement.
        $farmEditor = $this->memberOf($w['farm'], ['view_suppliers', 'update_suppliers'], 'editor');
        $this->inAccount($farmEditor, $w['farm'])->put("/supplier-relationships/{$rel->id}", ['price_per_liter' => '999', 'relationship_status' => 'active'])->assertSessionHasErrors('price_per_liter');
        $this->assertSame('450.00', $this->unscoped(fn () => $rel->fresh()->price_per_liter));

        // The buyer can.
        $this->inAccount($w['mccUser'], $w['mcc'])->put("/supplier-relationships/{$rel->id}", ['price_per_liter' => '480.50', 'relationship_status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('480.50', $this->unscoped(fn () => $rel->fresh()->price_per_liter));
        $this->assertSame(1, AuditLog::query()->where('action', 'supplier-relationships.updated')->count());

        // Relationships are never deleted.
        $this->delete("/supplier-relationships/{$rel->id}")->assertNotFound();

        // Outstanding balance = accepted, unpaid amounts between the two accounts.
        $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['quantity' => '100', 'unit_price' => '450', 'amount_paid' => '15000.00']);
        $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['quantity' => '10', 'unit_price' => '450', 'status' => 'pending']);
        $this->assertEquals(30000.0, $this->getJson('/supplier-relationships')->json('data.0.balance'));

        // Strangers see nothing.
        $this->inAccount($w['otherUser'], $w['other'])->getJson('/supplier-relationships')->assertJsonCount(0, 'data');
        $this->get("/supplier-relationships/{$rel->id}")->assertNotFound();
    }

    public function test_the_account_pickers_never_list_unrelated_accounts(): void
    {
        $w = $this->world();

        $page = $this->inAccount($w['mccUser'], $w['mcc'])->get('/milk-sales/create')->assertOk();
        $page->assertSee('Farmer Alice')->assertSee('Nyagatare MCC')->assertDontSee('Stranger');
        $this->get('/supplier-relationships/add')->assertOk()->assertDontSee('Stranger');
    }

    // --------------------------------------------------------------------- sales

    private function createSale($user, $account, array $payload = [])
    {
        $w = $this->world;

        return $this->postAs($user, $account, 'milk-sales', array_merge(['quantity' => '100', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')], $payload));
    }

    private array $world = [];

    private function saleByFarmer(array $w, array $payload = [])
    {
        return $this->postAs($w['farmUser'], $w['farm'], 'milk-sales', array_merge([
            'supplier_account_id' => $w['farm']->id, 'customer_account_id' => $w['mcc']->id,
            'quantity' => '100', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ], $payload));
    }

    public function test_a_supplier_records_a_sale_that_starts_pending_at_the_agreed_price(): void
    {
        $w = $this->world();

        $this->saleByFarmer($w)->assertSessionHasNoErrors();

        $sale = $this->unscoped(fn () => MilkSale::query()->sole());
        $this->assertSame('450.00', $sale->unit_price, 'defaults to the relationship price');
        $this->assertSame(['pending', 'unpaid', '0.00'], [$sale->status->value, $sale->payment_status, $sale->amount_paid]);
        $this->assertSame($w['farmUser']->id, $sale->recorded_by);
    }

    public function test_sale_party_and_relationship_rules(): void
    {
        $w = $this->world();

        // Same account on both sides.
        $this->saleByFarmer($w, ['customer_account_id' => $w['farm']->id])->assertSessionHasErrors('customer_account_id');
        // The user's account is neither supplier nor customer.
        $this->postAs($w['mccUser'], $w['mcc'], 'milk-sales', ['supplier_account_id' => $w['farm']->id, 'customer_account_id' => $w['other']->id, 'quantity' => '5', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors();
        // An unrelated account cannot even be referenced.
        $this->saleByFarmer($w, ['customer_account_id' => $w['other']->id])->assertSessionHasErrors('customer_account_id');
        // An inactive relationship blocks new sales.
        $this->unscoped(fn () => SupplierCustomer::query()->update(['relationship_status' => 'inactive']));
        $this->saleByFarmer($w)->assertSessionHasErrors('customer_account_id');
        $this->unscoped(fn () => SupplierCustomer::query()->update(['relationship_status' => 'active']));

        $this->saleByFarmer($w, ['quantity' => '0'])->assertSessionHasErrors('quantity');
        $this->saleByFarmer($w, ['quantity' => '1.005'])->assertSessionHasErrors('quantity');
        $this->saleByFarmer($w, ['unit_price' => '-1'])->assertSessionHasErrors('unit_price');
        $this->saleByFarmer($w, ['sale_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('sale_at');
        $this->assertSame(0, $this->unscoped(fn () => MilkSale::query()->count()));

        // The MCC may record the purchase too.
        $this->postAs($w['mccUser'], $w['mcc'], 'milk-sales', ['supplier_account_id' => $w['farm']->id, 'customer_account_id' => $w['mcc']->id, 'quantity' => '40', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
    }

    public function test_only_the_customer_accepts_or_rejects_and_a_reason_is_needed_to_reject(): void
    {
        $w = $this->world();
        $this->saleByFarmer($w);
        $sale = $this->unscoped(fn () => MilkSale::query()->sole());

        $this->inAccount($w['farmUser'], $w['farm'])->post("/milk-sales/{$sale->id}/transition", ['to' => 'accepted'])->assertSessionHasErrors('status');
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$sale->id}/transition", ['to' => 'rejected'])->assertSessionHasErrors('reason');
        $this->post("/milk-sales/{$sale->id}/transition", ['to' => 'bogus'])->assertSessionHasErrors('to');
        $this->post("/milk-sales/{$sale->id}/transition", ['to' => 'accepted'])->assertSessionHasNoErrors();

        $this->assertSame('accepted', $this->unscoped(fn () => $sale->fresh()->status->value));
        $log = AuditLog::query()->where('action', 'milk-sales.status_changed')->sole();
        $this->assertEquals(['from' => 'pending', 'to' => 'accepted', 'reason' => null], $log->changes);
        $this->post("/milk-sales/{$sale->id}/transition", ['to' => 'rejected', 'reason' => 'late'])->assertSessionHasErrors('status');
    }

    public function test_only_pending_sales_can_be_edited_and_parties_are_immutable(): void
    {
        $w = $this->world();
        $this->saleByFarmer($w);
        $sale = $this->unscoped(fn () => MilkSale::query()->sole());

        $this->put("/milk-sales/{$sale->id}", ['quantity' => '120', 'unit_price' => '455', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i'), 'supplier_account_id' => $w['other']->id, 'customer_account_id' => $w['mcc']->id])->assertSessionHasNoErrors();
        $fresh = $this->unscoped(fn () => $sale->fresh());
        $this->assertSame(['120.00', '455.00', $w['farm']->id], [$fresh->quantity, $fresh->unit_price, $fresh->supplier_account_id]);

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$sale->id}/transition", ['to' => 'accepted']);
        $this->inAccount($w['farmUser'], $w['farm'])->put("/milk-sales/{$sale->id}", ['quantity' => '1', 'sale_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors(['quantity' => __('resources.errors.sale_locked')]);
        $this->delete("/milk-sales/{$sale->id}")->assertNotFound();
    }

    public function test_payments_follow_the_money_rules(): void
    {
        $w = $this->world();
        $sale = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['quantity' => '33.33', 'unit_price' => '1.10']); // total 36.66 exactly
        $pay = fn (array $p) => $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$sale->id}/payments", array_merge(['method' => 'cash'], $p));
        $state = fn () => $this->unscoped(fn () => $sale->fresh());

        $pay(['amount' => '0'])->assertSessionHasErrors('amount');
        $pay(['amount' => '-5'])->assertSessionHasErrors('amount');
        $pay(['amount' => '10.005'])->assertSessionHasErrors('amount');
        $pay(['amount' => '36.67'])->assertSessionHasErrors(['amount' => __('resources.errors.exceeds_outstanding')]);
        $pay(['amount' => '10', 'method' => 'barter'])->assertSessionHasErrors('method');
        $this->assertSame('0.00', $state()->amount_paid);

        $pay(['amount' => '10.10', 'reference' => 'MM-1'])->assertSessionHasNoErrors();
        $this->assertSame(['10.10', 'unpaid'], [$state()->amount_paid, $state()->payment_status], 'the stored vocabulary stays unpaid|paid; partial is a display state');

        $pay(['amount' => '1', 'reference' => 'MM-1'])->assertSessionHasErrors(['reference' => __('resources.errors.duplicate_payment')]);
        $pay(['amount' => '26.57'])->assertSessionHasErrors('amount');
        $pay(['amount' => '26.56', 'reference' => 'MM-2', 'method' => 'mobile_money'])->assertSessionHasNoErrors();

        $this->assertSame(['36.66', 'paid'], [$state()->amount_paid, $state()->payment_status]);
        $pay(['amount' => '0.01'])->assertSessionHasErrors('amount');
        $this->assertCount(2, $state()->payment_history);
        $this->assertSame(2, AuditLog::query()->where('action', 'milk-sales.payment_recorded')->count());
        $this->assertSame('0.00', bcsub(bcmul('33.33', '1.10', 2), $state()->amount_paid, 2));
    }

    public function test_only_the_customer_can_pay_and_only_accepted_sales(): void
    {
        $w = $this->world();
        $accepted = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser']);
        $pending = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['status' => 'pending']);

        $this->inAccount($w['farmUser'], $w['farm'])->post("/milk-sales/{$accepted->id}/payments", ['amount' => '100', 'method' => 'cash'])->assertForbidden();
        $this->inAccount($w['otherUser'], $w['other'])->post("/milk-sales/{$accepted->id}/payments", ['amount' => '100', 'method' => 'cash'])->assertNotFound();
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$pending->id}/payments", ['amount' => '100', 'method' => 'cash'])->assertSessionHasErrors(['amount' => __('resources.errors.sale_not_accepted')]);

        $viewer = $this->memberOf($w['mcc'], ['view_sales'], 'viewer');
        $this->inAccount($viewer, $w['mcc'])->post("/milk-sales/{$accepted->id}/payments", ['amount' => '100', 'method' => 'cash'])->assertForbidden();
        $this->post("/milk-sales/{$accepted->id}/transition", ['to' => 'cancelled', 'reason' => 'x'])->assertForbidden();
        $this->assertSame('0.00', $this->unscoped(fn () => $accepted->fresh()->amount_paid));
    }

    public function test_a_paid_sale_cannot_be_cancelled_but_an_unpaid_accepted_one_can(): void
    {
        $w = $this->world();
        $unpaid = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser']);
        $paid = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['amount_paid' => '10.00', 'payment_status' => 'unpaid']);
        $this->inAccount($w['mccUser'], $w['mcc']);

        $this->post("/milk-sales/{$paid->id}/transition", ['to' => 'cancelled', 'reason' => 'mistake'])->assertSessionHasErrors('status');
        $this->post("/milk-sales/{$unpaid->id}/transition", ['to' => 'cancelled'])->assertSessionHasErrors('reason');
        $this->post("/milk-sales/{$unpaid->id}/transition", ['to' => 'cancelled', 'reason' => 'duplicate entry'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('duplicate entry', $this->unscoped(fn () => $unpaid->fresh()->notes));

        $this->post("/milk-sales/{$unpaid->id}/transition", ['to' => 'deleted'])->assertSessionHasNoErrors();
        $this->assertSame('deleted', $this->unscoped(fn () => $unpaid->fresh()->status->value));
        $this->assertNotNull($this->unscoped(fn () => MilkSale::query()->find($unpaid->id)), 'soft delete keeps the row');
    }

    public function test_third_parties_cannot_see_or_touch_a_sale(): void
    {
        $w = $this->world();
        $sale = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser']);

        $this->inAccount($w['otherUser'], $w['other']);
        $this->get("/milk-sales/{$sale->id}")->assertNotFound();
        $this->get("/milk-sales/{$sale->id}/edit")->assertNotFound();
        $this->put("/milk-sales/{$sale->id}", ['quantity' => '1'])->assertNotFound();
        $this->post("/milk-sales/{$sale->id}/transition", ['to' => 'cancelled', 'reason' => 'x'])->assertNotFound();
        $this->getJson('/milk-sales')->assertJsonCount(0, 'data');

        // the farm sees the sale on its sales page; the collection centre sees it on its COLLECTION page (never mixed with its sales)
        $this->inAccount($w['farmUser'], $w['farm'])->getJson('/milk-sales')->assertJsonCount(1, 'data');
        $this->inAccount($w['mccUser'], $w['mcc'])->getJson('/milk-sales?direction=bought')->assertJsonCount(1, 'data');
        $this->inAccount($w['mccUser'], $w['mcc'])->getJson('/milk-sales')->assertJsonCount(0, 'data');
    }

    public function test_sales_permissions_use_the_legacy_role_codes(): void
    {
        $w = $this->world();
        $sale = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['status' => 'pending']);
        $viewer = $this->memberOf($w['mcc'], ['view_sales'], 'viewer');
        $unrelatedPerm = $this->memberOf($w['mcc'], ['view_suppliers', 'mcc_view_operations'], 'other');

        $this->inAccount($viewer, $w['mcc'])->get('/milk-sales')->assertOk();
        $this->get("/milk-sales/{$sale->id}")->assertOk()->assertDontSee(__('crud.actions.edit'));
        $this->get('/milk-sales/create')->assertForbidden();
        $this->post("/milk-sales/{$sale->id}/transition", ['to' => 'accepted'])->assertForbidden();
        $this->inAccount($unrelatedPerm, $w['mcc'])->get('/milk-sales')->assertForbidden();
    }

    public function test_the_sale_page_shows_totals_payments_and_actions(): void
    {
        $w = $this->world();
        $sale = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['quantity' => '10', 'unit_price' => '450']);
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$sale->id}/payments", ['amount' => '1500', 'method' => 'mobile_money', 'reference' => 'TX-42']);

        $this->get("/milk-sales/{$sale->id}")->assertOk()->assertSee('4,500.00')->assertSee('3,000.00')->assertSee('TX-42')->assertSee(__('dairy.sale.record_payment'));
        $this->inAccount($w['farmUser'], $w['farm'])->get("/milk-sales/{$sale->id}")->assertOk()->assertDontSee(__('dairy.sale.record_payment'));
    }

    // ---------------------------------------------------------- rejection reasons

    public function test_rejection_reasons_are_platform_managed_reference_data(): void
    {
        $platform = $this->platformUser();
        $this->actingAs($platform);

        $this->post('/platform/rejection-reasons', ['name' => 'Antibiotic residue', 'sort_order' => 1, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post('/platform/rejection-reasons', ['name' => 'Antibiotic residue'])->assertSessionHasErrors('name');
        $reason = MilkRejectionReason::query()->sole();
        $this->assertTrue($reason->is_active);

        $this->put("/platform/rejection-reasons/{$reason->id}", ['name' => 'Antibiotic residue', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($reason->fresh()->is_active);
        $this->get('/platform/rejection-reasons')->assertOk()->assertSee('Antibiotic residue');

        [$mcc, $mccUser] = $this->dairyParty('MCC', self::MCC_CODES);
        $this->inAccount($mccUser, $mcc)->get('/platform/rejection-reasons')->assertForbidden();
    }

    public function test_legacy_payment_history_entries_still_render_and_new_ones_keep_the_legacy_keys(): void
    {
        $w = $this->world();
        $sale = $this->saleBetween($w['farm'], $w['mcc'], $w['mccUser'], ['quantity' => '10', 'unit_price' => '100', 'amount_paid' => '400.00']);
        $this->unscoped(fn () => $sale->forceFill(['payment_history' => [['date' => '2025-01-05', 'amount' => '400', 'notes' => 'paid in cash']]])->save());

        $this->inAccount($w['mccUser'], $w['mcc'])->get("/milk-sales/{$sale->id}")->assertOk()->assertSee('paid in cash')->assertSee('2025-01-05')->assertSee(__('dairy.state.partial'));

        $this->post("/milk-sales/{$sale->id}/payments", ['amount' => '600', 'method' => 'cash', 'reference' => 'R-9'])->assertSessionHasNoErrors();
        $entry = $this->unscoped(fn () => collect($sale->fresh()->payment_history)->last());
        $this->assertSame(['600.00', 'R-9', 'R-9'], [$entry['amount'], $entry['notes'], $entry['reference']]);
        $this->assertArrayHasKey('date', $entry);
        $this->assertSame('paid', $this->unscoped(fn () => $sale->fresh()->payment_status));
        $this->post("/milk-sales/{$sale->id}/payments", ['amount' => '1', 'method' => 'cash', 'reference' => 'paid in cash'])->assertSessionHasErrors('amount');
    }
}
