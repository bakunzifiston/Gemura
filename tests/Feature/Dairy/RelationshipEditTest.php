<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\SupplierCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class RelationshipEditTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', ['view_suppliers', 'create_suppliers', 'update_suppliers', 'view_customers', 'create_customers', 'update_customers', 'view_sales']);
        $this->makeRole('supplier', ['orders.view'], ['slug' => 'supplier']);
        $this->makeRole('customer', ['orders.view'], ['slug' => 'customer']);
    }

    private function newSupplier(array $o = []): SupplierCustomer
    {
        $this->inAccount($this->mccUser, $this->mcc)->post('/supplier-relationships/new', array_merge(['first_name' => 'Marie', 'last_name' => 'Uwase', 'phone' => '250788123456', 'email' => 'marie@example.test', 'national_id' => '1199080012345678', 'address' => 'Gatsibo', 'price_per_liter' => '420', 'bank_name' => 'Bank of Kigali', 'bank_account_number' => '0123456789012', 'cooperative_member' => '1'], $o))->assertSessionHasNoErrors();

        return $this->unscoped(fn () => SupplierCustomer::query()->latest('created_at')->firstOrFail());
    }

    private function newCustomer(): SupplierCustomer
    {
        $this->inAccount($this->mccUser, $this->mcc)->post('/supplier-relationships/new-customer', ['first_name' => 'Jean', 'last_name' => 'Mugabo', 'phone' => '250788555111', 'email' => 'jean@example.test', 'type' => 'customer', 'price_per_liter' => '600', 'national_id' => '1198580012345678', 'address' => 'Kigali'])->assertSessionHasNoErrors();

        return $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $this->mcc->id)->latest('created_at')->firstOrFail());
    }

    private function details(SupplierCustomer $r)
    {
        return $this->inAccount($this->mccUser, $this->mcc)->get("/supplier-relationships/{$r->id}/details");
    }

    private function save(SupplierCustomer $r, array $o = [])
    {
        return $this->inAccount($this->mccUser, $this->mcc)->put("/supplier-relationships/{$r->id}/details", $o);
    }

    private function supplierForm(array $o = []): array
    {
        return array_merge(['first_name' => 'Marie', 'last_name' => 'Uwase', 'phone' => '250788123456', 'email' => 'marie@example.test', 'national_id' => '1199080012345678', 'address' => 'Gatsibo', 'price_per_liter' => '420.00', 'average_supply_quantity' => '0', 'relationship_status' => 'active', 'bank_name' => 'Bank of Kigali', 'bank_account_number' => '0123456789012', 'cooperative_member' => '1'], $o);
    }

    public function test_the_edit_page_shows_all_the_information_of_a_supplier_the_mcc_registered(): void
    {
        $r = $this->newSupplier();

        $this->details($r)->assertOk()->assertSee('Marie Uwase')->assertSee('value="Marie"', false)->assertSee('value="Uwase"', false)->assertSee('value="250788123456"', false)->assertSee('value="marie@example.test"', false)
            ->assertSee('value="1199080012345678"', false)->assertSee('value="Gatsibo"', false)->assertSee('value="Bank of Kigali"', false)->assertSee('value="0123456789012"', false)
            ->assertSee('value="420.00"', false)->assertSee('Cooperative member')->assertSee('Supplier')->assertSee('SUP-');
    }

    public function test_saving_updates_the_person_their_account_and_the_terms_together(): void
    {
        $r = $this->newSupplier();

        $this->save($r, $this->supplierForm(['first_name' => 'Marie-Claire', 'phone' => '0788 999 000', 'email' => '', 'address' => 'Nyagatare', 'price_per_liter' => '450', 'bank_name' => 'Equity', 'cooperative_member' => '0', 'relationship_status' => 'inactive']))
            ->assertSessionHasNoErrors()->assertRedirect(route('supplier-relationships.show', $r));

        $person = User::query()->where('first_name', 'Marie-Claire')->sole();
        $account = Account::query()->findOrFail($person->default_account_id);
        $this->assertSame(['Marie-Claire Uwase', '250788999000', null, 'Nyagatare', null], [$person->name, $person->phone, $person->email, $person->address, $person->supplier_segment]);
        $this->assertSame(['Marie-Claire Uwase', 'Equity'], [$account->name, $account->bank_name]);
        $fresh = $this->unscoped(fn () => $r->fresh());
        $this->assertSame(['450.00', 'inactive'], [$fresh->price_per_liter, $fresh->relationship_status->value]);
    }

    public function test_the_audit_trail_lists_changed_field_names_but_no_personal_values(): void
    {
        $r = $this->newSupplier();
        $this->save($r, $this->supplierForm(['phone' => '250788777000', 'address' => 'Somewhere secret']))->assertSessionHasNoErrors();

        $encoded = json_encode(AuditLog::query()->where('action', 'supplier-relationships.details_updated')->sole()->changes);
        $this->assertStringContainsString('phone', $encoded);
        $this->assertStringContainsString('address', $encoded);
        $this->assertStringNotContainsString('250788777000', $encoded);
        $this->assertStringNotContainsString('Somewhere secret', $encoded);
    }

    public function test_an_invalid_change_saves_nothing_at_all(): void
    {
        $r = $this->newSupplier();

        $this->save($r, $this->supplierForm(['price_per_liter' => '999', 'phone' => '123']))->assertSessionHasErrors('phone');
        $this->assertSame('420.00', $this->unscoped(fn () => $r->fresh()->price_per_liter));

        // A phone number that belongs to someone else is refused; the person's own number is fine.
        $this->makeUser(['phone' => '250788000111']);
        $this->save($r, $this->supplierForm(['price_per_liter' => '999', 'phone' => '250788000111']))->assertSessionHasErrors('phone');
        $this->assertSame('420.00', $this->unscoped(fn () => $r->fresh()->price_per_liter));
        $this->save($r, $this->supplierForm(['price_per_liter' => '430']))->assertSessionHasNoErrors();
    }

    public function test_once_the_person_has_signed_in_their_details_are_no_longer_editable_or_shown(): void
    {
        $r = $this->newSupplier();
        User::query()->where('first_name', 'Marie')->update(['last_login' => now()]);

        $this->details($r)->assertOk()->assertDontSee('marie@example.test')->assertDontSee('250788123456')->assertDontSee('1199080012345678')->assertDontSee('Bank of Kigali')->assertSee(__('dairy.relationship_edit.not_managed'))->assertSee('value="420.00"', false);

        // Personal fields in the request are ignored; the terms still save.
        $this->save($r, ['relationship_status' => 'active', 'price_per_liter' => '410', 'first_name' => 'Hacked', 'phone' => '250788000999'])->assertSessionHasNoErrors();
        $this->assertSame(['Marie', '250788123456'], User::query()->where('registration_type', 'onboarded')->get(['first_name', 'phone'])->map(fn ($u) => [$u->first_name, $u->phone])->first());
        $this->assertSame('410.00', $this->unscoped(fn () => $r->fresh()->price_per_liter));
    }

    public function test_a_linked_existing_account_never_exposes_personal_data(): void
    {
        [$farm, $farmUser] = $this->dairyParty('Farmer Alice', self::FARMER_CODES);
        $r = $this->relate($this->mcc, $farm, '450.00');

        $this->details($r)->assertOk()->assertSee('Farmer Alice')->assertDontSee($farmUser->email)->assertDontSee($farmUser->phone)->assertSee(__('dairy.relationship_edit.not_managed'));
    }

    public function test_a_person_registered_by_another_account_is_not_managed_here(): void
    {
        $r = $this->newSupplier();
        [$rival, $rivalUser] = $this->dairyParty('Rival MCC', ['view_suppliers', 'update_suppliers']);
        $this->unscoped(fn () => SupplierCustomer::query()->create(['supplier_account_id' => $r->supplier_account_id, 'customer_account_id' => $rival->id, 'price_per_liter' => '400', 'average_supply_quantity' => '0', 'relationship_status' => 'active']));
        $rivalRelationship = $this->unscoped(fn () => SupplierCustomer::query()->where('customer_account_id', $rival->id)->sole());

        $this->inAccount($rivalUser, $rival)->get("/supplier-relationships/{$rivalRelationship->id}/details")->assertOk()->assertDontSee('marie@example.test')->assertDontSee('250788123456')->assertSee(__('dairy.relationship_edit.not_managed'));
        $this->inAccount($rivalUser, $rival)->put("/supplier-relationships/{$rivalRelationship->id}/details", ['relationship_status' => 'active', 'price_per_liter' => '1', 'first_name' => 'Hacked'])->assertSessionHasNoErrors();
        $this->assertSame('Marie', User::query()->where('registration_type', 'onboarded')->value('first_name'));
        $this->inAccount($rivalUser, $rival)->get("/supplier-relationships/{$r->id}/details")->assertNotFound(); // not their relationship
    }

    public function test_a_customer_the_mcc_registered_is_editable_with_their_type_and_a_locked_price(): void
    {
        $r = $this->newCustomer();

        $this->details($r)->assertOk()->assertSee('value="Jean"', false)->assertSee('value="jean@example.test"', false)->assertSee('Customer')->assertSee(__('dairy.relationship_edit.price_locked'))->assertSee('Type');
        $this->save($r, ['relationship_status' => 'active', 'first_name' => 'Jean', 'last_name' => 'Mugabo', 'phone' => '250788555111', 'email' => 'jean@example.test', 'national_id' => '', 'address' => 'Musanze', 'type' => 'collector'])->assertSessionHasNoErrors();

        $person = User::query()->where('first_name', 'Jean')->sole();
        $this->assertSame(['collector', 'Musanze', null], [$person->account_type->value, $person->address, $person->nid]);
        $this->save($r, ['relationship_status' => 'active', 'price_per_liter' => '1', 'first_name' => 'Jean', 'last_name' => 'Mugabo', 'phone' => '250788555111'])->assertSessionHasErrors('price_per_liter'); // we are the supplier: the price is the customer's
        $this->assertSame('600.00', $this->unscoped(fn () => $r->fresh()->price_per_liter));
    }

    public function test_it_needs_the_update_permission_and_stays_inside_the_account(): void
    {
        $r = $this->newSupplier();
        $viewer = $this->memberOf($this->mcc, ['view_suppliers'], 'viewer');
        [$other, $otherUser] = $this->dairyParty('Other', ['view_suppliers', 'update_suppliers']);

        $this->inAccount($viewer, $this->mcc)->get("/supplier-relationships/{$r->id}/details")->assertForbidden();
        $this->inAccount($viewer, $this->mcc)->put("/supplier-relationships/{$r->id}/details", $this->supplierForm())->assertForbidden();
        $this->inAccount($otherUser, $other)->get("/supplier-relationships/{$r->id}/details")->assertNotFound();
        $this->inAccount($otherUser, $other)->put("/supplier-relationships/{$r->id}/details", $this->supplierForm(['first_name' => 'Hacked']))->assertNotFound();
        $this->assertSame('Marie', User::query()->where('registration_type', 'onboarded')->value('first_name'));
    }

    public function test_the_row_and_record_page_edit_buttons_open_the_full_edit_page(): void
    {
        $r = $this->newSupplier();

        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertSee(route('supplier-relationships.details', $r), false);
        $this->inAccount($this->mccUser, $this->mcc)->get("/supplier-relationships/{$r->id}")->assertSee(route('supplier-relationships.details', $r), false);
    }

    public function test_the_edit_page_renders_in_kinyarwanda(): void
    {
        $r = $this->newSupplier();

        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get("/supplier-relationships/{$r->id}/details")->assertOk()->assertSee(__('dairy.relationship_edit.person', [], 'rw'));
    }
}
