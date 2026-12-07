<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\SupplierCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class RelationshipAddTest extends TestCase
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
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', ['view_suppliers', 'create_suppliers', 'update_suppliers', 'create_customers', 'view_customers', 'view_sales']);
        [$this->farm, $this->farmUser] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        $this->unscoped(fn () => $this->farm->forceFill(['code' => 'FARM-ALICE'])->save());
    }

    private function find(string $term, string $direction = 'supplier', ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $account ?? $this->mcc)->post('/supplier-relationships/find', ['term' => $term, 'direction' => $direction]);
    }

    private function add(Account $other, string $direction = 'supplier', string $price = '450.00', ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $account ?? $this->mcc)->post('/supplier-relationships/add', ['account_id' => $other->id, 'direction' => $direction, 'price_per_liter' => $price]);
    }

    private function links(): int
    {
        return $this->unscoped(fn () => SupplierCustomer::query()->count());
    }

    // ------------------------------------------------------------------ finding accounts

    public function test_an_account_is_found_by_exact_code_or_by_a_members_email_or_phone_and_nothing_else(): void
    {
        $this->find('farm-alice')->assertOk()->assertSee('Farmer Alice');
        $this->find($this->farmUser->email)->assertOk()->assertSee('Farmer Alice');
        $this->find($this->farmUser->phone)->assertOk()->assertSee('Farmer Alice');
        $this->find('0'.substr($this->farmUser->phone, 3))->assertOk()->assertSee('Farmer Alice'); // local phone format

        // No browsing: partial names and partial codes find nothing.
        $this->find('Farmer')->assertOk()->assertDontSee('Farmer Alice')->assertSee(__('dairy.relationship.none'));
        $this->find('FARM-AL')->assertOk()->assertDontSee('Farmer Alice');
        $this->find('ab')->assertSessionHasErrors('term');
    }

    public function test_platform_inactive_and_own_accounts_are_never_offered(): void
    {
        $this->unscoped(fn () => Account::query()->create(['name' => 'Platform Secret', 'code' => 'PLAT-X', 'type' => 'admin', 'status' => 'active']));
        $this->unscoped(fn () => Account::query()->create(['name' => 'Closed Farm', 'code' => 'CLOSED-1', 'type' => 'tenant', 'status' => 'inactive']));
        $this->unscoped(fn () => $this->mcc->forceFill(['code' => 'MCC-SELF'])->save());

        $this->find('PLAT-X')->assertOk()->assertDontSee('Platform Secret')->assertSee(__('dairy.relationship.none'));
        $this->find('CLOSED-1')->assertOk()->assertDontSee('Closed Farm')->assertSee(__('dairy.relationship.none'));
        $this->find('MCC-SELF')->assertOk()->assertSee(__('dairy.relationship.none'));
    }

    public function test_searching_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->find("CODE-{$i}")->assertOk();
        }

        $this->find('CODE-21')->assertStatus(429);
    }

    // ------------------------------------------------------------------ adding

    public function test_the_mcc_adds_a_supplier_and_both_accounts_see_the_relationship(): void
    {
        $this->add($this->farm)->assertSessionHasNoErrors()->assertRedirect(route('supplier-relationships.index'));

        $r = $this->unscoped(fn () => SupplierCustomer::query()->sole());
        $this->assertSame([$this->farm->id, $this->mcc->id, '450.00', 'active'], [$r->supplier_account_id, $r->customer_account_id, $r->price_per_liter, $r->relationship_status->value]);
        $log = AuditLog::query()->where('action', 'supplier-relationships.created')->sole();
        $this->assertSame(['supplier', $this->farm->id], [$log->changes['direction'], $log->changes['other_account_id']]);

        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertOk()->assertSee('Farmer Alice');
        $this->inAccount($this->farmUser, $this->farm)->get('/supplier-relationships')->assertOk()->assertSee('Nyagatare MCC');
        $this->find('FARM-ALICE')->assertSee(__('dairy.relationship.already'));
    }

    public function test_the_mcc_adds_a_customer_it_sells_to(): void
    {
        $this->add($this->farm, 'customer', '600.00')->assertSessionHasNoErrors();

        $r = $this->unscoped(fn () => SupplierCustomer::query()->sole());
        $this->assertSame([$this->mcc->id, $this->farm->id, '600.00'], [$r->supplier_account_id, $r->customer_account_id, $r->price_per_liter]);
    }

    public function test_adding_is_refused_for_duplicates_self_unavailable_accounts_and_bad_prices(): void
    {
        $this->add($this->farm)->assertSessionHasNoErrors();
        $this->add($this->farm)->assertSessionHasErrors('account_id');
        $this->assertSame(1, $this->links());

        $this->add($this->mcc, 'supplier')->assertSessionHasErrors('account_id');
        $admin = $this->unscoped(fn () => Account::query()->create(['name' => 'Platform', 'code' => 'P', 'type' => 'admin', 'status' => 'active']));
        $closed = $this->unscoped(fn () => Account::query()->create(['name' => 'Closed', 'code' => 'C', 'type' => 'tenant', 'status' => 'inactive']));
        $this->add($admin)->assertSessionHasErrors('account_id');
        $this->add($closed)->assertSessionHasErrors('account_id');

        [$other] = $this->dairyParty('Other Farm', self::FARMER_CODES);
        $this->add($other, 'supplier', '-5')->assertSessionHasErrors('price_per_liter');
        $this->add($other, 'supplier', '450.123')->assertSessionHasErrors('price_per_liter');
        $this->add($other, 'supplier', 'abc')->assertSessionHasErrors('price_per_liter');
        $this->add($other, 'sideways')->assertSessionHasErrors('direction');
        $this->assertSame(1, $this->links());
    }

    public function test_an_inactive_relationship_must_be_reactivated_not_added_again(): void
    {
        $this->relate($this->mcc, $this->farm, '450.00', 'inactive');

        $this->add($this->farm)->assertSessionHasErrors(['account_id' => __('resources.errors.relationship_inactive')]);
        $this->assertSame(1, $this->links());
    }

    public function test_the_permission_for_the_direction_is_required(): void
    {
        $onlySuppliers = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'sup');
        $onlyCustomers = $this->memberOf($this->mcc, ['view_customers', 'create_customers'], 'cus');
        $viewer = $this->memberOf($this->mcc, ['view_suppliers'], 'view');

        $this->add($this->farm, 'customer', '1', $onlySuppliers)->assertForbidden();
        $this->find('FARM-ALICE', 'customer', $onlySuppliers)->assertForbidden();
        $this->add($this->farm, 'supplier', '1', $onlyCustomers)->assertForbidden();
        $this->inAccount($viewer, $this->mcc)->get('/supplier-relationships/add')->assertForbidden();
        $this->add($this->farm, 'supplier', '1', $viewer)->assertForbidden();
        $this->assertSame(0, $this->links());

        $this->add($this->farm, 'supplier', '450', $onlySuppliers)->assertSessionHasNoErrors();
    }

    public function test_a_third_account_never_sees_the_relationship(): void
    {
        [$third, $thirdUser] = $this->dairyParty('Third Party', ['view_suppliers', 'view_customers', 'create_suppliers']);
        $this->add($this->farm)->assertSessionHasNoErrors();

        $this->inAccount($thirdUser, $third)->get('/supplier-relationships')->assertOk()->assertDontSee('Farmer Alice')->assertDontSee('Nyagatare MCC');
    }

    // ------------------------------------------------------------------ editing and the generic form

    public function test_the_supplier_side_can_deactivate_but_not_change_the_price_while_the_customer_can(): void
    {
        $this->add($this->farm, 'customer', '600.00')->assertSessionHasNoErrors(); // we are the supplier
        $r = $this->unscoped(fn () => SupplierCustomer::query()->sole());

        $this->inAccount($this->mccUser, $this->mcc)->put("/supplier-relationships/{$r->id}", ['price_per_liter' => '999.00', 'relationship_status' => 'active'])->assertSessionHasErrors('price_per_liter');
        $this->inAccount($this->mccUser, $this->mcc)->put("/supplier-relationships/{$r->id}", ['price_per_liter' => '600.00', 'relationship_status' => 'inactive'])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $this->unscoped(fn () => $r->fresh()->relationship_status->value));

        $farmEditor = $this->memberOf($this->farm, ['update_customers', 'view_customers', 'view_suppliers', 'update_suppliers'], 'farm-editor');
        $this->inAccount($farmEditor, $this->farm)->put("/supplier-relationships/{$r->id}", ['price_per_liter' => '650.00', 'relationship_status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('650.00', $this->unscoped(fn () => $r->fresh()->price_per_liter));
    }

    public function test_the_list_offers_the_new_flow_and_the_old_generic_create_form_is_gone(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertOk()->assertSee(__('dairy.relationship.add_button'))->assertSee(route('supplier-relationships.start'), false);
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/add')->assertOk()->assertSee(__('dairy.relationship.add_title'));
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/create')->assertNotFound();
        $this->inAccount($this->mccUser, $this->mcc)->post('/supplier-relationships', ['supplier_account_id' => $this->farm->id, 'price_per_liter' => '1'])->assertNotFound();
    }

    public function test_the_pages_render_in_kinyarwanda(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/supplier-relationships/add')->assertOk()->assertSee(__('dairy.relationship.add_title', [], 'rw'));
    }
}
