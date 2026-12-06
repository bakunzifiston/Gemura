<?php

namespace Tests\Feature\Authorization;

use App\Http\Middleware\EnsureActiveAccount;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    public function test_ordinary_member_with_the_permission_can_view_the_accounts_records(): void
    {
        $account = $this->makeAccount();
        $data = $this->seedLivestock($account);
        $user = $this->memberOf($account, ['farms.view', 'animals.view', 'poultry.view', 'pigs.view']);

        $this->inAccount($user, $account)->getJson('/farms')->assertOk()->assertJsonPath('data.0.id', $data['farm']->id);
        $this->getJson("/farms/{$data['farm']->id}")->assertOk()->assertJsonPath('name', $data['farm']->name);
        $this->getJson("/animals/{$data['animal']->id}")->assertOk();
        $this->getJson("/poultry/{$data['flock']->id}")->assertOk();
        $this->getJson("/pigs/{$data['batch']->id}")->assertOk();
    }

    public function test_missing_account_permission_is_forbidden_per_module(): void
    {
        $account = $this->makeAccount();
        $data = $this->seedLivestock($account);
        $user = $this->memberOf($account, ['farms.view']); // nothing for animals/poultry/pigs

        $this->inAccount($user, $account)->getJson('/farms')->assertOk();
        $this->getJson('/animals')->assertForbidden();
        $this->getJson("/animals/{$data['animal']->id}")->assertForbidden();
        $this->getJson("/poultry/{$data['flock']->id}")->assertForbidden();
        $this->getJson("/pigs/{$data['batch']->id}")->assertForbidden();
    }

    public function test_inactive_membership_grants_no_access_even_with_a_valid_role(): void
    {
        $account = $this->makeAccount();
        $data = $this->seedLivestock($account);
        $user = $this->makeUser();
        $this->enroll($user, $account, $this->makeRole('r', ['farms.view']));
        DB::table('account_memberships')->where('user_id', $user->id)->update(['status' => 'inactive']);

        $this->inAccount($user, $account)->getJson("/farms/{$data['farm']->id}")->assertForbidden();
        $this->getJson('/farms')->assertForbidden();
    }

    public function test_membership_revoked_mid_session_takes_effect_on_the_next_request(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);
        $user = $this->memberOf($account, ['farms.view']);

        $this->inAccount($user, $account)->getJson('/farms')->assertOk();
        DB::table('account_memberships')->where('user_id', $user->id)->update(['status' => 'inactive']);

        $this->getJson('/farms')->assertForbidden();
        $this->assertNull(session(EnsureActiveAccount::SESSION_KEY));
    }

    public function test_user_without_active_account_is_sent_to_account_selection(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['farms.view']);

        $this->actingAs($user)->get('/farms')->assertRedirect(route('account.select'));
        $this->getJson('/farms')->assertForbidden();
    }

    public function test_session_pointing_at_an_account_without_membership_is_rejected(): void
    {
        $mine = $this->makeAccount();
        $other = $this->makeAccount();
        $this->seedLivestock($other);
        $user = $this->memberOf($mine, ['farms.view']);

        $this->inAccount($user, $other)->getJson('/farms')->assertForbidden();
    }

    public function test_user_can_switch_only_to_accounts_with_a_valid_assignment(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $c = $this->makeAccount();
        $role = $this->makeRole('r', ['farms.view']);
        $user = $this->makeUser();
        $this->enroll($user, $a, $role);
        $this->enroll($user, $b, $role);
        $this->enroll($user, $c, $role, 'active', 'inactive');
        $this->unscoped(fn () => $this->seedLivestock($b));

        $this->inAccount($user, $a)->post('/account/switch', ['account_id' => $b->id])->assertRedirect(route('home'));
        $this->assertSame($b->id, session(EnsureActiveAccount::SESSION_KEY));
        $this->getJson('/farms')->assertOk()->assertJsonCount(1, 'data');

        $this->post('/account/switch', ['account_id' => $c->id])->assertForbidden();
        $this->post('/account/switch', ['account_id' => $this->makeAccount()->id])->assertForbidden();
        $this->assertSame($b->id, session(EnsureActiveAccount::SESSION_KEY), 'a refused switch changes nothing');
        $this->assertSame(1, AuditLog::query()->where('action', 'account_switched')->count());
        $this->assertSame(2, AuditLog::query()->where('action', 'account_switch_denied')->count());
    }

    public function test_account_selection_page_lists_only_valid_accounts(): void
    {
        $role = $this->makeRole('r', ['farms.view']);
        $ok = $this->makeAccount(['name' => 'Visible Dairy']);
        $off = $this->makeAccount(['name' => 'Hidden Dairy']);
        $user = $this->makeUser();
        $this->enroll($user, $ok, $role);
        $this->enroll($user, $off, $role, 'active', 'inactive');

        $this->actingAs($user)->get('/account/select')->assertOk()->assertSee('Visible Dairy')->assertDontSee('Hidden Dairy');
    }

    public function test_login_selects_default_account_when_valid_or_single_account(): void
    {
        $role = $this->makeRole('r', ['farms.view']);
        $a = $this->makeAccount();
        $b = $this->makeAccount();

        $single = $this->makeUser(['phone' => '250711000001']);
        $this->enroll($single, $a, $role);
        $this->post('/login', ['login' => '250711000001', 'password' => 'Secret123']);
        $this->assertSame($a->id, session(EnsureActiveAccount::SESSION_KEY));
        $this->post('/logout');

        $multi = $this->makeUser(['phone' => '250711000002', 'default_account_id' => $b->id]);
        $this->enroll($multi, $a, $role);
        $this->enroll($multi, $b, $role);
        $this->post('/login', ['login' => '250711000002', 'password' => 'Secret123']);
        $this->assertSame($b->id, session(EnsureActiveAccount::SESSION_KEY));
        $this->post('/logout');

        $stale = $this->makeUser(['phone' => '250711000003', 'default_account_id' => $b->id]);
        $this->enroll($stale, $a, $role);
        $this->enroll($stale, $b, $role, 'active', 'inactive');
        $this->enroll($this->makeUser(), $b, $role);
        $this->post('/login', ['login' => '250711000003', 'password' => 'Secret123']);
        $this->assertSame($a->id, session(EnsureActiveAccount::SESSION_KEY), 'invalid default falls back to the only valid account');
    }

    public function test_guests_cannot_reach_account_or_platform_routes(): void
    {
        $this->get('/farms')->assertRedirect('/login');
        $this->get('/platform/accounts')->assertRedirect('/login');
        $this->post('/account/switch', ['account_id' => (string) Str::uuid()])->assertRedirect('/login');
    }

    public function test_active_account_cannot_be_chosen_through_request_input(): void
    {
        $mine = $this->makeAccount();
        $other = $this->makeAccount();
        $this->seedLivestock($mine);
        $theirs = $this->seedLivestock($other);
        $user = $this->memberOf($mine, ['farms.view']);

        $this->inAccount($user, $mine)
            ->withHeaders(['X-Account-Id' => $other->id])
            ->getJson('/farms?account_id='.$other->id)
            ->assertOk()
            ->assertJsonMissing(['id' => $theirs['farm']->id]);
    }
}
