<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class NewCustomerTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', ['view_customers', 'create_customers', 'view_suppliers', 'create_suppliers', 'view_sales', 'orders.view']);
        $this->makeRole('customer', ['orders.view'], ['slug' => 'customer']);
    }

    private function payload(array $o = []): array
    {
        return array_merge(['first_name' => 'Jean', 'last_name' => 'Mugabo', 'phone' => '250788555111', 'email' => 'jean@example.test', 'type' => 'customer', 'price_per_liter' => '600', 'national_id' => '1198580012345678', 'address' => 'Kigali'], $o);
    }

    private function create(array $o = [], ?User $user = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $this->mcc)->post('/supplier-relationships/new-customer', $this->payload($o));
    }

    private function person(): User
    {
        return User::query()->where('first_name', 'Jean')->firstOrFail();
    }

    public function test_the_form_shows_the_requested_fields(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/new-customer')->assertOk()
            ->assertSee('First name')->assertSee('Last name')->assertSee('Phone')->assertSee('250788123456')->assertSee('Email')->assertSee('email@example.com')
            ->assertSee('Type')->assertSee('— Select type —')->assertSee('Price per litre (RWF)')->assertSee('National ID')->assertSee('Address')->assertSee('Optional')
            ->assertSee('Create customer')->assertSee('New supplier')->assertSee('Existing account');
    }

    public function test_creating_a_customer_makes_the_person_their_account_and_a_relationship_where_we_are_the_supplier(): void
    {
        $this->create()->assertSessionHasNoErrors()->assertRedirect(route('supplier-relationships.index'));

        $person = $this->person();
        $account = Account::query()->where('name', 'Jean Mugabo')->sole();
        $r = $this->unscoped(fn () => SupplierCustomer::query()->sole());

        $this->assertSame(['Jean Mugabo', '250788555111', 'jean@example.test', '1198580012345678', 'Kigali', 'customer', 'onboarded', null], [$person->name, $person->phone, $person->email, $person->nid, $person->address, $person->account_type->value, $person->registration_type->value, $person->supplier_segment]);
        $this->assertSame([$this->mcc->id, $account->id, '600.00', 'active'], [$r->supplier_account_id, $r->customer_account_id, $r->price_per_liter, $r->relationship_status->value]);
        $this->assertSame('customer', UserAccount::query()->where('user_id', $person->id)->where('account_id', $account->id)->sole()->role);
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertOk()->assertSee('Jean Mugabo');
    }

    public function test_only_name_and_phone_are_required_and_the_price_defaults_to_zero(): void
    {
        $this->create(['email' => '', 'type' => '', 'price_per_liter' => '', 'national_id' => '', 'address' => ''])->assertSessionHasNoErrors();

        $person = $this->person();
        $this->assertSame(['customer', null, null, null], [$person->account_type->value, $person->email, $person->nid, $person->address]);
        $this->assertSame('0.00', $this->unscoped(fn () => SupplierCustomer::query()->sole()->price_per_liter));
    }

    public function test_the_type_is_one_of_the_known_buyer_types(): void
    {
        $this->create(['type' => 'collector'])->assertSessionHasNoErrors();
        $this->assertSame('collector', $this->person()->account_type->value);

        $this->create(['first_name' => 'Other', 'phone' => '250788555222', 'email' => 'o@example.test', 'national_id' => '1111111111', 'type' => 'owner'])->assertSessionHasErrors('type');
        $this->create(['first_name' => 'Other', 'phone' => '250788555222', 'email' => 'o@example.test', 'national_id' => '1111111111', 'type' => 'supplier'])->assertSessionHasErrors('type');
        $this->assertSame(1, User::query()->where('registration_type', 'onboarded')->count());
    }

    public function test_validation_and_duplicates(): void
    {
        $this->create(['first_name' => '', 'last_name' => '', 'phone' => ''])->assertSessionHasErrors(['first_name', 'last_name', 'phone']);
        $this->create(['phone' => '123'])->assertSessionHasErrors('phone');
        $this->create(['email' => 'bad'])->assertSessionHasErrors('email');
        $this->create(['price_per_liter' => '-3'])->assertSessionHasErrors('price_per_liter');
        $this->create(['price_per_liter' => '1.234'])->assertSessionHasErrors('price_per_liter');
        $this->create(['national_id' => '1'])->assertSessionHasErrors('national_id');

        $this->create()->assertSessionHasNoErrors();
        $this->create(['first_name' => 'B', 'email' => 'b@example.test', 'national_id' => ''])->assertSessionHasErrors(['phone' => __('resources.errors.supplier_phone_exists')]);
        $this->create(['first_name' => 'C', 'phone' => '250788555333', 'national_id' => ''])->assertSessionHasErrors(['email' => __('resources.errors.supplier_email_exists')]);
        $this->create(['first_name' => 'D', 'phone' => '250788555444', 'email' => 'd@example.test'])->assertSessionHasErrors(['national_id' => __('resources.errors.supplier_nid_exists')]);
        $this->assertSame(1, User::query()->where('account_type', 'customer')->count());
        $this->assertSame(1, $this->unscoped(fn () => SupplierCustomer::query()->count()));
    }

    public function test_it_needs_the_create_customers_permission_and_the_add_button_goes_to_the_right_form(): void
    {
        $supplierOnly = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'sup');
        $customerOnly = $this->memberOf($this->mcc, ['view_customers', 'create_customers'], 'cus');

        $this->inAccount($supplierOnly, $this->mcc)->get('/supplier-relationships/new-customer')->assertForbidden();
        $this->create([], $supplierOnly)->assertForbidden();
        $this->assertSame(0, User::query()->where('first_name', 'Jean')->count());

        $this->inAccount($supplierOnly, $this->mcc)->get('/supplier-relationships/start')->assertRedirect(route('supplier-relationships.new'));
        $this->inAccount($customerOnly, $this->mcc)->get('/supplier-relationships/start')->assertRedirect(route('supplier-relationships.new-customer'));
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/start')->assertRedirect(route('supplier-relationships.new'));
        $this->create([], $customerOnly)->assertSessionHasNoErrors();
    }

    public function test_the_audit_trail_has_no_personal_data_and_other_accounts_see_nothing(): void
    {
        $this->create()->assertSessionHasNoErrors();

        $encoded = json_encode(AuditLog::query()->where('action', 'supplier-relationships.customer_registered')->sole()->changes);
        foreach (['1198580012345678', '250788555111', 'jean@example.test', 'Kigali'] as $secret) {
            $this->assertStringNotContainsString($secret, $encoded);
        }

        [$third, $thirdUser] = $this->dairyParty('Third', ['view_suppliers', 'view_customers']);
        $this->inAccount($thirdUser, $third)->get('/supplier-relationships')->assertOk()->assertDontSee('Jean Mugabo');
    }

    public function test_the_page_renders_in_kinyarwanda(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/supplier-relationships/new-customer')->assertOk()->assertSee(__('dairy.customer_new.title', [], 'rw'));
    }
}
