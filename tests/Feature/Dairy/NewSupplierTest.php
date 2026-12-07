<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class NewSupplierTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', ['view_suppliers', 'create_suppliers', 'update_suppliers', 'view_sales', 'members.view', 'members.create', 'members.assign_roles', 'orders.view']);
        $this->makeRole('supplier', ['orders.view'], ['slug' => 'supplier']);
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'first_name' => 'Marie', 'last_name' => 'Uwase', 'phone' => '250788123456', 'email' => 'marie@example.test', 'national_id' => '1199080012345678',
            'address' => 'Gatsibo, Eastern Province', 'price_per_liter' => '420', 'bank_name' => 'Bank of Kigali', 'bank_account_number' => '0123456789012',
        ], $o);
    }

    private function create(array $o = [], ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $account ?? $this->mcc)->post('/supplier-relationships/new', $this->payload($o));
    }

    private function person(): User
    {
        return User::query()->where('first_name', 'Marie')->firstOrFail();
    }

    public function test_the_form_shows_the_requested_fields(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/new')->assertOk()
            ->assertSee('First name')->assertSee('Last name')->assertSee('Phone')->assertSee('250788123456')->assertSee('Email')->assertSee('Cooperative member')
            ->assertSee('MCC staff access')->assertSee('Price per litre (RWF)')->assertSee('National ID')->assertSee('Address')->assertSee('Bank name')->assertSee('e.g. Bank of Kigali')
            ->assertSee('Bank account number')->assertSee('Cancel')->assertSee('Create supplier');
    }

    public function test_creating_a_supplier_makes_the_person_their_account_and_the_relationship(): void
    {
        $this->create(['cooperative_member' => '1'])->assertSessionHasNoErrors()->assertRedirect(route('supplier-relationships.index'));

        $person = $this->person();
        $account = Account::query()->where('name', 'Marie Uwase')->sole();
        $relationship = $this->unscoped(fn () => SupplierCustomer::query()->sole());

        $this->assertSame(['Marie Uwase', '250788123456', 'marie@example.test', '1199080012345678', 'Gatsibo, Eastern Province', 'supplier', 'onboarded', 'cooperative_member', 'active'],
            [$person->name, $person->phone, $person->email, $person->nid, $person->address, $person->account_type->value, $person->registration_type->value, $person->supplier_segment, $person->status->value]);
        $this->assertSame([$account->id, 'Bank of Kigali', '0123456789012', 'tenant', 'active'], [$person->default_account_id, $account->bank_name, $account->bank_account_number, $account->type->value, $account->status->value]);
        $this->assertStringStartsWith('SUP-', $account->code);
        $this->assertSame([$account->id, $this->mcc->id, '420.00', 'active'], [$relationship->supplier_account_id, $relationship->customer_account_id, $relationship->price_per_liter, $relationship->relationship_status->value]);
        $this->assertSame('supplier', UserAccount::query()->where('user_id', $person->id)->where('account_id', $account->id)->sole()->role);

        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertOk()->assertSee('Marie Uwase');
    }

    public function test_optional_fields_can_be_left_out_and_phone_formats_are_normalised(): void
    {
        $this->create(['email' => '', 'address' => '', 'bank_name' => '', 'bank_account_number' => '', 'phone' => '0788 123 456'])->assertSessionHasNoErrors();

        $person = $this->person();
        $this->assertSame(['250788123456', null, null, null], [$person->phone, $person->email, $person->address, $person->supplier_segment]);
        $this->assertNull(Account::query()->where('name', 'Marie Uwase')->sole()->bank_name);
    }

    public function test_the_new_person_cannot_sign_in_until_a_password_is_reset(): void
    {
        $this->create()->assertSessionHasNoErrors();

        $person = $this->person();
        $this->assertFalse(Hash::check('', $person->password_hash));
        $this->assertGreaterThan(40, strlen($person->password_hash));
        auth()->logout(); // the form was submitted as the MCC user; the new person signs in as a guest
        $this->post('/login', ['login' => '250788123456', 'password' => 'Secret123'])->assertSessionHasErrors('login');
    }

    public function test_required_fields_and_formats_are_validated(): void
    {
        $this->create(['first_name' => '', 'last_name' => '', 'phone' => '', 'national_id' => '', 'price_per_liter' => ''])->assertSessionHasErrors(['first_name', 'last_name', 'phone', 'national_id', 'price_per_liter']);
        $this->create(['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->create(['phone' => 'abcdefghij'])->assertSessionHasErrors('phone');
        $this->create(['email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->create(['national_id' => '12'])->assertSessionHasErrors('national_id');
        $this->create(['price_per_liter' => '-1'])->assertSessionHasErrors('price_per_liter');
        $this->create(['price_per_liter' => '420.555'])->assertSessionHasErrors('price_per_liter');
        $this->create(['bank_account_number' => 'ABC'])->assertSessionHasErrors('bank_account_number');
        $this->assertSame(0, User::query()->where('first_name', 'Marie')->count());
        $this->assertSame(0, Account::query()->where('name', 'Marie Uwase')->count());
    }

    public function test_the_same_person_cannot_be_created_twice_and_nothing_is_left_behind(): void
    {
        $this->create()->assertSessionHasNoErrors();

        $this->create(['first_name' => 'Marie2', 'email' => 'other@example.test', 'national_id' => '9999999999'])->assertSessionHasErrors(['phone' => __('resources.errors.supplier_phone_exists')]);
        $this->create(['first_name' => 'Marie3', 'phone' => '250788999999', 'national_id' => '9999999999'])->assertSessionHasErrors(['email' => __('resources.errors.supplier_email_exists')]);
        $this->create(['first_name' => 'Marie4', 'phone' => '250788999998', 'email' => 'x@example.test'])->assertSessionHasErrors(['national_id' => __('resources.errors.supplier_nid_exists')]);

        $this->assertSame(1, User::query()->where('account_type', 'supplier')->count());
        $this->assertSame(1, $this->unscoped(fn () => SupplierCustomer::query()->count()));
        $this->assertSame(1, Account::query()->where('code', 'like', 'SUP-%')->count());
    }

    public function test_it_needs_the_create_suppliers_permission(): void
    {
        $viewer = $this->memberOf($this->mcc, ['view_suppliers'], 'view');
        $customerOnly = $this->memberOf($this->mcc, ['view_customers', 'create_customers'], 'cus');

        $this->inAccount($viewer, $this->mcc)->get('/supplier-relationships/new')->assertForbidden();
        $this->create([], $viewer)->assertForbidden();
        $this->create([], $customerOnly)->assertForbidden();
        $this->assertSame(0, User::query()->where('first_name', 'Marie')->count());
    }

    public function test_mcc_staff_access_adds_the_person_to_the_mcc_within_the_actors_permissions(): void
    {
        $staff = $this->makeRole('floor', ['orders.view']);
        $this->create(['mcc_staff_access' => '1', 'mcc_staff_role_id' => $staff->id])->assertSessionHasNoErrors();

        $person = $this->person();
        $link = UserAccount::query()->where('user_id', $person->id)->where('account_id', $this->mcc->id)->sole();
        $this->assertSame([$staff->id, 'active'], [$link->platform_role_id, $link->status->value]);
        $this->assertSame(1, AuditLog::query()->where('action', 'member_added')->count());
        $this->inAccount($person, $this->mcc)->get('/orders')->assertOk();
    }

    public function test_staff_access_cannot_grant_more_than_the_actor_holds_and_rolls_everything_back(): void
    {
        $boss = $this->makeRole('boss', ['payroll.manage']);

        $this->create(['mcc_staff_access' => '1', 'mcc_staff_role_id' => $boss->id])->assertSessionHasErrors('platform_role_id');
        $this->create(['mcc_staff_access' => '1', 'mcc_staff_role_id' => ''])->assertSessionHasErrors('mcc_staff_role_id');

        $this->assertSame(0, User::query()->where('first_name', 'Marie')->count(), 'a refused staff role leaves no person behind');
        $this->assertSame(0, Account::query()->where('name', 'Marie Uwase')->count());
        $this->assertSame(0, $this->unscoped(fn () => SupplierCustomer::query()->count()));
    }

    public function test_the_audit_trail_has_no_personal_data_and_other_accounts_see_nothing(): void
    {
        $this->create()->assertSessionHasNoErrors();

        $log = AuditLog::query()->where('action', 'supplier-relationships.supplier_registered')->sole();
        $encoded = json_encode($log->changes);
        foreach (['1199080012345678', '250788123456', 'marie@example.test', 'Bank of Kigali', '0123456789012', 'Gatsibo'] as $secret) {
            $this->assertStringNotContainsString($secret, $encoded);
        }

        [$third, $thirdUser] = $this->dairyParty('Third', ['view_suppliers', 'view_customers']);
        $this->inAccount($thirdUser, $third)->get('/supplier-relationships')->assertOk()->assertDontSee('Marie Uwase');
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertDontSee('1199080012345678')->assertDontSee('0123456789012');
    }

    public function test_the_list_button_opens_this_form_and_the_existing_account_tab_still_works(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships')->assertSee(route('supplier-relationships.start'), false);
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/add')->assertOk()->assertSee('New supplier')->assertSee('Existing account');
    }

    public function test_the_form_renders_in_kinyarwanda(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/supplier-relationships/new')->assertOk()->assertSee(__('dairy.supplier_new.title', [], 'rw'));
    }
}
