<?php

namespace Tests\Feature\Authorization;

use App\Http\Middleware\EnsureActiveAccount;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class PlatformAuthorizationTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private function platformAdmin(array $codes = ['platform.accounts.view', 'platform.account_data.view'])
    {
        $platformAccount = $this->makeAccount(['type' => 'admin', 'name' => 'Platform']);
        $user = $this->makeUser();
        $this->enroll($user, $platformAccount, $this->makeRole('platform-admin', $codes));

        return $user;
    }

    public function test_platform_administrator_can_list_accounts_with_directory_data_only(): void
    {
        $this->makeAccount(['name' => 'Alpha Dairy']);
        $admin = $this->platformAdmin();

        $response = $this->actingAs($admin)->getJson('/platform/accounts')->assertOk();

        $response->assertJsonFragment(['name' => 'Alpha Dairy']);
        $this->assertSame(['id', 'code', 'name', 'type', 'status'], array_keys($response->json('data.0')));
        $this->assertSame(1, AuditLog::query()->where('action', 'platform_accounts_listed')->where('user_id', $admin->id)->count());
    }

    public function test_platform_permission_does_not_open_account_business_records(): void
    {
        $account = $this->makeAccount();
        $data = $this->seedLivestock($account);
        $admin = $this->platformAdmin(['platform.accounts.view', 'platform.account_data.view', 'farms.manage']);

        $this->actingAs($admin)->getJson('/farms')->assertForbidden();
        $this->withSession([EnsureActiveAccount::SESSION_KEY => $account->id])->getJson("/farms/{$data['farm']->id}")->assertForbidden();
    }

    public function test_system_admin_role_held_in_a_tenant_account_is_not_platform_level(): void
    {
        $tenant = $this->makeAccount(['type' => 'tenant']);
        $user = $this->makeUser();
        $this->enroll($user, $tenant, $this->makeRole('system_admin', ['platform.accounts.view', 'platform.roles.manage', 'farms.manage']));

        $this->actingAs($user)->getJson('/platform/accounts')->assertForbidden();
        $this->postJson('/platform/support', ['account_id' => $tenant->id, 'reason' => 'trying my luck here'])->assertForbidden();
    }

    public function test_ordinary_members_and_guests_cannot_use_platform_routes(): void
    {
        $account = $this->makeAccount();
        $member = $this->memberOf($account, ['farms.manage', 'members.manage']);

        $this->actingAs($member)->getJson('/platform/accounts')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson('/platform/accounts')->assertUnauthorized();
    }

    public function test_platform_admin_without_a_permission_is_refused_that_operation(): void
    {
        $admin = $this->platformAdmin(['platform.audit.view']);

        $this->actingAs($admin)->getJson('/platform/accounts')->assertForbidden();
    }

    public function test_support_access_is_explicit_audited_scoped_and_read_only(): void
    {
        $target = $this->makeAccount();
        $other = $this->makeAccount();
        $mine = $this->seedLivestock($target);
        $theirs = $this->seedLivestock($other);
        $admin = $this->platformAdmin();

        $this->actingAs($admin);
        $this->postJson('/platform/support', ['account_id' => $target->id])->assertUnprocessable();
        $this->postJson('/platform/support', ['account_id' => $target->id, 'reason' => 'short'])->assertUnprocessable();
        $this->postJson('/platform/support', ['account_id' => $target->id, 'reason' => 'Ticket 4411: investigate missing farm'])->assertOk()->assertJsonPath('read_only', true);

        $this->getJson("/farms/{$mine['farm']->id}")->assertOk();
        $this->getJson("/farms/{$theirs['farm']->id}")->assertNotFound();
        $this->getJson('/farms')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson("/account/members/{$mine['farm']->id}/role", ['platform_role_id' => (string) Str::uuid()])->assertForbidden();

        $this->deleteJson('/platform/support')->assertOk();
        $this->getJson('/farms')->assertForbidden();

        $actions = AuditLog::query()->where('user_id', $admin->id)->pluck('action')->all();
        foreach (['support_access_started', 'support_access_request', 'support_access_ended'] as $expected) {
            $this->assertContains($expected, $actions);
        }
        $started = AuditLog::query()->where('action', 'support_access_started')->firstOrFail();
        $this->assertSame('Ticket 4411: investigate missing farm', $started->changes['reason']);
        $this->assertSame($target->id, $started->entity_id);
    }

    public function test_support_access_requires_the_dedicated_permission(): void
    {
        $account = $this->makeAccount();
        $admin = $this->platformAdmin(['platform.accounts.view']);

        $this->actingAs($admin)->postJson('/platform/support', ['account_id' => $account->id, 'reason' => 'looking around here'])->assertForbidden();
    }

    public function test_forged_support_session_does_not_help_a_user_without_the_permission(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);
        $member = $this->memberOf($account, ['farms.view']);

        $this->actingAs($member)->withSession([EnsureActiveAccount::SUPPORT_KEY => $account->id])->getJson('/farms')->assertForbidden();
    }

    public function test_support_sessions_are_time_limited_and_expire_with_an_audit_entry(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);
        $admin = $this->platformAdmin();

        $this->actingAs($admin);
        $response = $this->postJson('/platform/support', ['account_id' => $account->id, 'reason' => 'Ticket 77: verify imported farm data'])->assertOk();
        $this->assertEqualsWithDelta(now()->addMinutes(30)->getTimestamp(), Carbon::parse($response->json('expires_at'))->getTimestamp(), 5, 'default is 30 minutes');

        $this->travel(29)->minutes();
        $this->getJson('/farms')->assertOk();

        $this->travel(2)->minutes();
        $this->getJson('/farms')->assertForbidden();
        $this->getJson('/farms')->assertForbidden();
        $this->assertNull(session(EnsureActiveAccount::SUPPORT_KEY), 'expired session is discarded');
        $this->assertSame(1, AuditLog::query()->where('action', 'support_access_expired')->count());
        $this->assertSame('account', AuditLog::query()->where('action', 'support_access_expired')->firstOrFail()->entity_type);
    }

    public function test_support_duration_is_bounded_and_visible_in_the_audit_log(): void
    {
        $account = $this->makeAccount();
        $this->actingAs($this->platformAdmin());
        $reason = 'Ticket 12: reproduce reported issue';

        $this->postJson('/platform/support', ['account_id' => $account->id, 'reason' => $reason, 'duration_minutes' => 4])->assertUnprocessable();
        $this->postJson('/platform/support', ['account_id' => $account->id, 'reason' => $reason, 'duration_minutes' => 61])->assertUnprocessable();
        $this->postJson('/platform/support', ['account_id' => $account->id, 'reason' => $reason, 'duration_minutes' => 10])->assertOk();

        $log = AuditLog::query()->where('action', 'support_access_started')->sole();
        $this->assertSame(10, $log->changes['duration_minutes']);
        $this->assertArrayHasKey('expires_at', $log->changes);
        $this->assertSame($reason, $log->changes['reason']);
    }

    public function test_a_support_session_without_an_expiry_is_treated_as_expired(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);

        $this->actingAs($this->platformAdmin())->withSession([EnsureActiveAccount::SUPPORT_KEY => $account->id])->getJson('/farms')->assertForbidden();
    }

    public function test_switching_to_a_normal_account_ends_the_support_session(): void
    {
        $account = $this->makeAccount();
        $admin = $this->platformAdmin();
        $platformAccountId = DB::table('accounts')->where('type', 'admin')->value('id');

        $this->actingAs($admin)->postJson('/platform/support', ['account_id' => $account->id, 'reason' => 'Ticket 5: check settings page'])->assertOk();
        $this->post('/account/switch', ['account_id' => $platformAccountId])->assertRedirect(route('home'));

        $this->assertNull(session(EnsureActiveAccount::SUPPORT_KEY));
        $this->assertNull(session(EnsureActiveAccount::SUPPORT_EXPIRES_KEY));
    }
}
