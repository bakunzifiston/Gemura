<?php

namespace Tests\Feature\Admin;

use App\Authorization\PermissionService;
use App\Models\Account;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

/**
 * The backup holds memberships that never received a role (they give no access). The owner completes them by choosing a role:
 * nothing is assigned automatically and the normal anti-escalation rules still apply.
 */
class RolelessMembershipTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private function roleless(Account $account, string $status = 'active')
    {
        $person = $this->makeUser(['email' => 'staff-'.Str::random(5).'@example.test']);
        DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $account->id, 'user_id' => $person->id, 'status' => $status, 'updated_at' => now()]);

        return $person;
    }

    public function test_a_membership_without_a_role_gives_no_access_until_the_owner_completes_it(): void
    {
        $account = $this->makeAccount(['name' => 'Cooperative']);
        $owner = $this->memberOf($account, ['members.view', 'members.create', 'members.assign_roles', 'farms.view'], 'owner');
        $person = $this->roleless($account);
        $role = $this->makeRole('viewer', ['farms.view']);

        $this->assertSame([], app(PermissionService::class)->accountPermissions($person, $account->id));

        $this->inAccount($owner, $account)->post('/members', ['email' => $person->email, 'platform_role_id' => $role->id])->assertSessionHasNoErrors();
        app(PermissionService::class)->forget();

        $this->assertSame(['farms.view'], app(PermissionService::class)->accountPermissions($person, $account->id));
        $this->assertSame(1, DB::table('account_memberships')->where('account_id', $account->id)->where('user_id', $person->id)->count(), 'the existing membership is completed, not duplicated');
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'member_role_completed')->count()));
    }

    public function test_an_inactive_membership_and_a_full_member_are_still_refused(): void
    {
        $account = $this->makeAccount();
        $owner = $this->memberOf($account, ['members.view', 'members.create', 'members.assign_roles', 'farms.view'], 'owner');
        $role = $this->makeRole('viewer', ['farms.view']);
        $inactive = $this->roleless($account, 'inactive');
        $colleague = $this->memberOf($account, ['farms.view'], 'colleague');

        $this->inAccount($owner, $account)->post('/members', ['email' => $inactive->email, 'platform_role_id' => $role->id])->assertSessionHasErrors('email');
        $this->inAccount($owner, $account)->post('/members', ['email' => $colleague->email, 'platform_role_id' => $role->id])->assertSessionHasErrors('email');
    }

    public function test_someone_who_may_not_assign_roles_cannot_complete_a_membership(): void
    {
        $account = $this->makeAccount();
        $limited = $this->memberOf($account, ['members.view', 'members.create'], 'limited');
        $person = $this->roleless($account);
        $role = $this->makeRole('viewer', ['farms.view']);

        $this->inAccount($limited, $account)->post('/members', ['email' => $person->email, 'platform_role_id' => $role->id])->assertSessionHasErrors();
        $this->assertSame(0, DB::table('user_accounts')->where('user_id', $person->id)->count());
    }

    public function test_the_role_cannot_exceed_what_the_owner_may_grant(): void
    {
        $account = $this->makeAccount();
        $owner = $this->memberOf($account, ['members.view', 'members.create', 'members.assign_roles'], 'owner');
        $person = $this->roleless($account);
        $big = $this->makeRole('big', ['accounting.manage', 'payroll.approve']);

        $this->inAccount($owner, $account)->post('/members', ['email' => $person->email, 'platform_role_id' => $big->id])->assertSessionHasErrors('platform_role_id');
        $this->assertSame(0, DB::table('user_accounts')->where('user_id', $person->id)->count());
    }
}
