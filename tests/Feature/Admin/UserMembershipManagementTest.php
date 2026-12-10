<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/** The Users page shows every account and role of a person and lets an authorized platform administrator manage memberships. */
class UserMembershipManagementTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function staff(array $codes = ['platform.users.view', 'platform.users.manage']): User
    {
        return $this->platformUser($codes);
    }

    private function roleless(Account $account, User $person): void
    {
        DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $account->id, 'user_id' => $person->id, 'status' => 'active', 'updated_at' => now()]);
    }

    public function test_the_list_shows_every_account_and_role_and_flags_missing_ones(): void
    {
        $multi = $this->makeUser(['first_name' => 'Multi', 'email' => 'multi@example.test']);
        $this->enroll($multi, $this->makeAccount(['name' => 'Alpha Dairy']), $this->makeRole('manager', ['farms.view'], ['name' => 'Manager Role']));
        $this->enroll($multi, $this->makeAccount(['name' => 'Beta Farm']), $this->makeRole('farm-owner', ['farms.view'], ['name' => 'Owner Role']));
        $nobody = $this->makeUser(['first_name' => 'Nobody', 'email' => 'nobody@example.test']);
        $partial = $this->makeUser(['first_name' => 'Partial', 'email' => 'partial@example.test']);
        $this->roleless($this->makeAccount(['name' => 'Gamma Coop']), $partial);

        $page = $this->actingAs($this->staff())->get('/platform/users')->assertOk();
        $page->assertSeeInOrder(['Alpha Dairy', 'Manager Role', 'Beta Farm', 'Owner Role'])->assertSee('Gamma Coop')->assertSee('No role')->assertSee('No account');

        $this->actingAs($this->staff())->get('/platform/users?membership=none')->assertSee('nobody@example.test')->assertDontSee('multi@example.test')->assertDontSee('partial@example.test');
        $this->actingAs($this->staff())->get('/platform/users?membership=no_role')->assertSee('partial@example.test')->assertDontSee('multi@example.test');
        $this->actingAs($this->staff())->get('/platform/users?membership=multiple')->assertSee('multi@example.test')->assertDontSee('nobody@example.test');
        $this->assertNotNull($nobody);
    }

    public function test_viewing_does_not_offer_management_without_the_manage_permission(): void
    {
        $person = $this->makeUser(['email' => 'p@example.test']);
        $this->enroll($person, $this->makeAccount(['name' => 'Acct']), $this->makeRole('manager', ['farms.view']));
        $viewer = $this->staff(['platform.users.view']);

        $this->actingAs($viewer)->get('/platform/users')->assertOk()->assertDontSee('Manage accounts and roles');
        $this->actingAs($viewer)->post("/platform/users/{$person->id}/memberships", ['account' => 'Acct', 'platform_role_id' => $this->makeRole('x')->id, 'reason' => 'because'])->assertForbidden();
        $this->actingAs($this->makeUser())->get('/platform/users')->assertForbidden();
    }

    public function test_an_administrator_adds_a_user_to_an_account_with_a_role_and_it_is_audited(): void
    {
        $account = $this->makeAccount(['name' => 'Delta MCC']);
        $role = $this->makeRole('manager', ['farms.view']);
        $person = $this->makeUser(['email' => 'new@example.test']);

        $this->actingAs($this->staff())->post("/platform/users/{$person->id}/memberships", ['account' => 'delta mcc', 'platform_role_id' => $role->id, 'reason' => 'Confirmed by the cooperative'])->assertSessionHasNoErrors();

        $this->assertSame([$role->slug, 'active'], [DB::table('user_accounts')->where('user_id', $person->id)->value('role'), DB::table('account_memberships')->where('user_id', $person->id)->value('status')]);
        $this->assertSame('Confirmed by the cooperative', AuditLog::query()->where('action', 'platform.membership_added')->sole()->changes['reason']);

        $this->actingAs($this->staff())->post("/platform/users/{$person->id}/memberships", ['account' => 'Delta MCC', 'platform_role_id' => $role->id, 'reason' => 'again'])->assertSessionHasErrors('membership');
        $this->assertSame(1, DB::table('user_accounts')->where('user_id', $person->id)->count(), 'no duplicate membership');
        $this->assertNotNull($account);
    }

    public function test_a_membership_without_a_role_is_completed_not_duplicated(): void
    {
        $account = $this->makeAccount(['name' => 'Epsilon']);
        $person = $this->makeUser(['email' => 'e@example.test']);
        $this->roleless($account, $person);
        $role = $this->makeRole('viewer', ['farms.view']);

        $this->actingAs($this->staff())->post("/platform/users/{$person->id}/memberships", ['account' => $account->id, 'platform_role_id' => $role->id, 'reason' => 'Complete it'])->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('account_memberships')->where('user_id', $person->id)->count());
        $this->assertSame($role->id, DB::table('user_accounts')->where('user_id', $person->id)->value('platform_role_id'));
        $this->assertSame(1, AuditLog::query()->where('action', 'platform.membership_role_completed')->count());
    }

    public function test_changing_a_role_and_deactivating_write_both_rows_and_need_a_reason(): void
    {
        $account = $this->makeAccount(['name' => 'Zeta']);
        $person = $this->makeUser(['email' => 'z@example.test']);
        $link = $this->enroll($person, $account, $this->makeRole('manager', ['farms.view']));
        $newRole = $this->makeRole('farm-owner', ['farms.view']);
        $staff = $this->staff();

        $this->actingAs($staff)->post("/platform/memberships/{$link->id}/role", ['platform_role_id' => $newRole->id, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($staff)->post("/platform/memberships/{$link->id}/role", ['platform_role_id' => $newRole->id, 'reason' => 'Promoted'])->assertSessionHasNoErrors();
        $this->assertSame([$newRole->slug, $newRole->id], [$link->fresh()->role, $link->fresh()->platform_role_id]);

        $this->actingAs($staff)->post("/platform/memberships/{$link->id}/status", ['active' => 0, 'reason' => 'Left the team'])->assertSessionHasNoErrors();
        $this->assertSame(['inactive', 'inactive'], [$link->fresh()->status->value, DB::table('account_memberships')->where('user_id', $person->id)->value('status')]);
        $this->actingAs($staff)->post("/platform/memberships/{$link->id}/status", ['active' => 1, 'reason' => 'Came back'])->assertSessionHasNoErrors();
        $this->assertSame('active', DB::table('account_memberships')->where('user_id', $person->id)->value('status'));
        $this->assertSame(3, AuditLog::query()->where('action', 'like', 'platform.membership_%')->count());
    }

    public function test_system_roles_the_platform_account_and_your_own_membership_are_protected(): void
    {
        $staff = $this->staff();
        $systemRole = $this->makeRole('sys', ['farms.view'], ['is_system' => true]);
        $okRole = $this->makeRole('ok', ['farms.view']);
        $person = $this->makeUser(['email' => 's@example.test']);
        $account = $this->makeAccount(['name' => 'Eta']);
        $platformAccount = Account::query()->where('type', 'admin')->firstOrFail();

        $this->actingAs($staff)->post("/platform/users/{$person->id}/memberships", ['account' => 'Eta', 'platform_role_id' => $systemRole->id, 'reason' => 'try it'])->assertSessionHasErrors('platform_role_id');
        $this->actingAs($staff)->post("/platform/users/{$person->id}/memberships", ['account' => $platformAccount->id, 'platform_role_id' => $okRole->id, 'reason' => 'try it'])->assertSessionHasErrors('membership');
        $this->actingAs($staff)->post("/platform/users/{$person->id}/memberships", ['account' => 'No Such Account', 'platform_role_id' => $okRole->id, 'reason' => 'try it'])->assertSessionHasErrors('account');

        $ownLink = DB::table('user_accounts')->where('user_id', $staff->id)->value('id');
        $this->actingAs($staff)->post("/platform/memberships/{$ownLink}/status", ['active' => 0, 'reason' => 'oops now'])->assertSessionHasErrors('membership');
        $this->assertSame('active', DB::table('user_accounts')->where('id', $ownLink)->value('status'));

        $other = $this->makeUser();
        $adminLink = $this->enroll($other, $platformAccount, $this->makeRole('padmin', ['platform.users.view']));
        $this->actingAs($staff)->post("/platform/memberships/{$adminLink->id}/role", ['platform_role_id' => $okRole->id, 'reason' => 'demote'])->assertSessionHasErrors('membership');
        $this->assertNotNull($account);
    }

    public function test_an_inactive_user_cannot_be_added_to_an_account(): void
    {
        $person = $this->makeUser(['email' => 'i@example.test', 'status' => 'inactive']);
        $this->makeAccount(['name' => 'Theta']);

        $this->actingAs($this->staff())->post("/platform/users/{$person->id}/memberships", ['account' => 'Theta', 'platform_role_id' => $this->makeRole('ok')->id, 'reason' => 'try it'])->assertSessionHasErrors('membership');
    }

    public function test_each_user_shows_the_mcc_they_belong_to_or_supply(): void
    {
        $mcc = $this->makeAccount(['name' => 'Kinigi Dairy MCC']);
        $manager = $this->makeUser(['first_name' => 'Boss', 'email' => 'boss@example.test']);
        $this->enroll($manager, $mcc, $this->makeRole('manager', ['farms.view']));

        $farm = $this->makeAccount(['name' => 'Small Farm']);
        $farmer = $this->makeUser(['first_name' => 'Farmer', 'email' => 'farmer@example.test', 'account_type' => 'supplier']);
        $this->enroll($farmer, $farm, $this->makeRole('farm-owner', ['farms.view']));
        $loner = $this->makeUser(['first_name' => 'Loner', 'email' => 'loner@example.test', 'account_type' => 'supplier']);
        $this->enroll($loner, $this->makeAccount(['name' => 'Lonely Farm']), $this->makeRole('farm-owner-2', ['farms.view']));

        $now = now();
        DB::table('suppliers_customers')->insert(['id' => (string) Str::uuid(), 'supplier_account_id' => $farm->id, 'customer_account_id' => $mcc->id, 'price_per_liter' => 400, 'relationship_status' => 'active', 'created_at' => $now, 'updated_at' => $now]);

        $this->actingAs($this->staff())->get('/platform/users?q=farmer')->assertOk()->assertSee('Kinigi Dairy MCC');
        $this->actingAs($this->staff())->get('/platform/users?q=boss')->assertOk()->assertSee('Kinigi Dairy MCC');
        $this->actingAs($this->staff())->get('/platform/users?q=loner')->assertOk()->assertDontSee('Kinigi Dairy MCC');
    }

    public function test_the_kyc_label_filters_the_list_by_that_status(): void
    {
        $this->makeUser(['email' => 'waiting@example.test']);
        $done = $this->makeUser(['email' => 'checked@example.test']);
        DB::table('users')->where('id', $done->id)->update(['kyc_status' => 'verified']);

        $page = $this->actingAs($this->staff())->get('/platform/users?kyc=verified')->assertOk();
        $page->assertSee('checked@example.test')->assertDontSee('waiting@example.test');
        $this->actingAs($this->staff())->get('/platform/users?kyc=bogus')->assertSessionHasErrors('kyc');
        $this->actingAs($this->staff())->get('/platform/users')->assertSee('kyc=verified', false);
    }

    public function test_an_administrator_reviews_kyc_with_a_reason_and_it_is_audited(): void
    {
        $staff = $this->staff();
        $person = $this->makeUser(['email' => 'kyc@example.test']);
        DB::table('users')->where('id', $person->id)->update(['id_number' => '1199880012345678']);

        $this->actingAs($staff)->get('/platform/users')->assertDontSee('1199880012345678');
        $this->actingAs($staff)->post("/platform/users/{$person->id}/kyc", ['kyc_status' => 'verified', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($staff)->post("/platform/users/{$person->id}/kyc", ['kyc_status' => 'bogus', 'reason' => 'checked'])->assertSessionHasErrors('kyc_status');

        $this->actingAs($staff)->post("/platform/users/{$person->id}/kyc", ['kyc_status' => 'verified', 'reason' => 'ID matches the card'])->assertSessionHasNoErrors();
        $fresh = $person->fresh();
        $this->assertSame(['verified', $staff->id], [$fresh->kyc_status->value, $fresh->kyc_verified_by]);
        $this->assertNotNull($fresh->kyc_verified_at);

        $this->actingAs($staff)->post("/platform/users/{$person->id}/kyc", ['kyc_status' => 'rejected', 'reason' => 'Photo unreadable'])->assertSessionHasNoErrors();
        $fresh = $person->fresh();
        $this->assertSame(['rejected', 'Photo unreadable', null], [$fresh->kyc_status->value, $fresh->kyc_rejection_reason, $fresh->kyc_verified_by]);
        $this->assertSame(2, AuditLog::query()->where('action', 'platform.user_kyc_changed')->count());
        $this->actingAs($staff)->get('/platform/users')->assertSee('Photo unreadable');
    }

    public function test_kyc_review_needs_the_manage_permission_and_never_your_own(): void
    {
        $person = $this->makeUser(['email' => 'other@example.test']);
        $viewer = $this->staff(['platform.users.view']);
        $this->actingAs($viewer)->post("/platform/users/{$person->id}/kyc", ['kyc_status' => 'verified', 'reason' => 'looks fine'])->assertForbidden();
        $this->assertSame('pending', $person->fresh()->kyc_status->value);

        $staff = $this->staff();
        $this->actingAs($staff)->post("/platform/users/{$staff->id}/kyc", ['kyc_status' => 'verified', 'reason' => 'my own'])->assertSessionHasErrors('user');
    }
}
