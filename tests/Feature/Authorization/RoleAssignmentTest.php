<?php

namespace Tests\Feature\Authorization;

use App\Models\AuditLog;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class RoleAssignmentTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    /** Manager holds farms.manage + animals.view + members.manage. */
    private function setUpAccount(): array
    {
        $account = $this->makeAccount();
        $managerRole = $this->makeRole('manager', ['farms.manage', 'animals.view', 'members.assign_roles']);
        $manager = $this->makeUser();
        $this->enroll($manager, $account, $managerRole);

        $viewerRole = $this->makeRole('viewer', ['farms.view']);
        $member = $this->makeUser();
        $memberRow = $this->enroll($member, $account, $viewerRole);

        return [$account, $manager, $managerRole, $member, $memberRow, $viewerRole];
    }

    private function assign($actor, $account, UserAccount $row, $roleId)
    {
        return $this->inAccount($actor, $account)->postJson("/account/members/{$row->id}/role", ['platform_role_id' => $roleId]);
    }

    public function test_authorized_manager_can_assign_a_role_within_their_own_permissions(): void
    {
        [$account, $manager, , $member, $row] = $this->setUpAccount();
        $newRole = $this->makeRole('clerk', ['farms.view', 'farms.edit', 'animals.view']);

        $this->assign($manager, $account, $row, $newRole->id)->assertOk()->assertJsonPath('platform_role_id', $newRole->id);

        $row->refresh();
        $this->assertSame($newRole->id, $row->platform_role_id);
        $this->assertSame($newRole->slug, $row->role, 'legacy text role kept in sync');
        $log = AuditLog::query()->where('action', 'role_assigned')->firstOrFail();
        $this->assertSame($manager->id, $log->user_id);
        $this->assertSame($newRole->slug, $log->changes['role_after']);
        $this->assertSame($member->id, $log->changes['target_user_id']);
    }

    public function test_member_without_members_manage_cannot_assign_roles(): void
    {
        [$account, , , , $row, $viewerRole] = $this->setUpAccount();
        $other = $this->makeUser();
        $otherRow = $this->enroll($other, $account, $viewerRole);
        $low = $this->makeRole('low', ['farms.view']);

        $this->assign($this->makeUserIn($account, ['farms.manage', 'members.manage']), $account, $row, $low->id)->assertForbidden();
        $this->assertSame($viewerRole->id, $row->refresh()->platform_role_id);
        $this->assertSame($viewerRole->id, $otherRow->refresh()->platform_role_id);
    }

    private function makeUserIn($account, array $codes)
    {
        $user = $this->makeUser();
        $this->enroll($user, $account, $this->makeRole('x'.Str::random(3), $codes));

        return $user;
    }

    public function test_privilege_escalation_to_a_role_with_permissions_the_actor_lacks_is_refused_and_audited(): void
    {
        [$account, $manager, , , $row, $viewerRole] = $this->setUpAccount();
        $powerful = $this->makeRole('powerful', ['farms.view', 'animals.manage']); // animals.edit etc. > manager's animals.view

        $this->assign($manager, $account, $row, $powerful->id)->assertForbidden()->assertJsonPath('reason', 'privilege_escalation');

        $this->assertSame($viewerRole->id, $row->refresh()->platform_role_id);
        $log = AuditLog::query()->where('action', 'role_assignment_denied')->firstOrFail();
        $this->assertSame('privilege_escalation', $log->changes['reason']);
        $this->assertSame($manager->id, $log->user_id);
    }

    public function test_user_cannot_change_their_own_role(): void
    {
        [$account, $manager, $managerRole] = $this->setUpAccount();
        $self = UserAccount::query()->where('user_id', $manager->id)->firstOrFail();
        $weaker = $this->makeRole('weaker', ['farms.view']);

        $this->assign($manager, $account, $self, $weaker->id)->assertForbidden()->assertJsonPath('reason', 'self_assignment');
        $this->assertSame($managerRole->id, $self->refresh()->platform_role_id);
    }

    public function test_manager_cannot_modify_a_member_who_outranks_them(): void
    {
        [$account, $manager] = $this->setUpAccount();
        $boss = $this->makeUser();
        $bossRow = $this->enroll($boss, $account, $this->makeRole('boss', ['farms.manage', 'animals.manage', 'members.assign_roles']));
        $low = $this->makeRole('low', ['farms.view']);

        $this->assign($manager, $account, $bossRow, $low->id)->assertForbidden()->assertJsonPath('reason', 'target_outranks_actor');
    }

    public function test_system_inactive_and_unassignable_roles_cannot_be_assigned(): void
    {
        [$account, $manager, , , $row] = $this->setUpAccount();

        foreach ([
            'system_role' => $this->makeRole('sys', ['farms.view'], ['is_system' => true]),
            'role_not_assignable' => $this->makeRole('na', ['farms.view'], ['is_assignable' => false]),
        ] as $reason => $role) {
            $this->assign($manager, $account, $row, $role->id)->assertForbidden()->assertJsonPath('reason', $reason);
        }

        $inactive = $this->makeRole('off', ['farms.view'], ['is_active' => false]);
        $this->assign($manager, $account, $row, $inactive->id)->assertForbidden()->assertJsonPath('reason', 'role_not_assignable');
    }

    public function test_member_of_another_account_cannot_be_reached_by_id(): void
    {
        [$account, $manager] = $this->setUpAccount();
        $other = $this->makeAccount();
        $foreign = $this->enroll($this->makeUser(), $other, $this->makeRole('foreign', ['farms.view']));
        $low = $this->makeRole('low', ['farms.view']);
        $before = $foreign->platform_role_id;

        $this->assign($manager, $account, $foreign, $low->id)->assertNotFound();
        $this->assertSame($before, $foreign->refresh()->platform_role_id);
    }

    public function test_extra_payload_fields_cannot_elevate_a_role(): void
    {
        [$account, $manager, , , $row, $viewerRole] = $this->setUpAccount();
        $low = $this->makeRole('low', ['farms.view']);

        $this->inAccount($manager, $account)->postJson("/account/members/{$row->id}/role", [
            'platform_role_id' => $low->id, 'role' => 'system_admin', 'permissions' => ['platform.roles.manage'], 'account_id' => (string) Str::uuid(),
        ])->assertOk();

        $row->refresh();
        $this->assertSame($low->slug, $row->role);
        $this->assertNull($row->permissions);
        $this->assertSame($account->id, $row->account_id);
    }

    public function test_invalid_input_and_unknown_roles_are_rejected(): void
    {
        [$account, $manager, , , $row] = $this->setUpAccount();

        $this->assign($manager, $account, $row, 'not-a-uuid')->assertUnprocessable();
        $this->assign($manager, $account, $row, (string) Str::uuid())->assertUnprocessable();
        $this->inAccount($manager, $account)->postJson('/account/members/not-a-uuid/role', ['platform_role_id' => (string) Str::uuid()])->assertNotFound();
    }

    public function test_revoking_the_actors_membership_stops_role_assignment(): void
    {
        [$account, $manager, , , $row, $viewerRole] = $this->setUpAccount();
        $low = $this->makeRole('low', ['farms.view']);
        DB::table('account_memberships')->where('user_id', $manager->id)->update(['status' => 'inactive']);

        $this->assign($manager, $account, $row, $low->id)->assertForbidden();
        $this->assertSame($viewerRole->id, $row->refresh()->platform_role_id);
    }

    public function test_a_role_change_takes_effect_immediately_on_the_members_next_request(): void
    {
        [$account, $manager, , $member, $row] = $this->setUpAccount();
        $this->seedLivestock($account);
        $noFarms = $this->makeRole('nofarms', ['animals.view']);

        $this->inAccount($member, $account)->getJson('/farms')->assertOk();
        $this->assign($manager, $account, $row, $noFarms->id)->assertOk();
        $this->inAccount($member, $account)->getJson('/farms')->assertForbidden();
    }
}
