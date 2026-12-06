<?php

namespace Tests\Feature\Authorization;

use App\Authorization\PermissionCatalog;
use App\Authorization\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class PermissionServiceTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private function service(): PermissionService
    {
        return new PermissionService(app(PermissionCatalog::class));
    }

    public function test_active_membership_with_role_grants_the_roles_permissions_only(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['farms.view', 'animals.edit']);

        $service = $this->service();
        $this->assertTrue($service->can($user, 'farms.view', $account->id));
        $this->assertTrue($service->can($user, 'animals.edit', $account->id));
        $this->assertFalse($service->can($user, 'farms.delete', $account->id));
        $this->assertFalse($service->can($user, 'poultry.view', $account->id));
    }

    public function test_nothing_is_granted_for_any_invalid_link_in_the_chain(): void
    {
        $role = $this->makeRole('r', ['farms.view']);

        $cases = [
            'inactive membership' => fn ($u, $a) => $this->enroll($u, $a, $role, 'active', 'inactive'),
            'pending membership' => fn ($u, $a) => $this->enroll($u, $a, $role, 'active', 'pending'),
            'inactive user_accounts' => fn ($u, $a) => $this->enroll($u, $a, $role, 'inactive', 'active'),
            'inactive role' => fn ($u, $a) => $this->enroll($u, $a, $this->makeRole('off', ['farms.view'], ['is_active' => false])),
            'role id missing (text role only)' => function ($u, $a) use ($role) {
                $row = $this->enroll($u, $a, $role);
                DB::table('user_accounts')->where('id', $row->id)->update(['platform_role_id' => null, 'role' => $role->slug]);
            },
            'no membership row' => function ($u, $a) use ($role) {
                $this->enroll($u, $a, $role);
                DB::table('account_memberships')->where('user_id', $u->id)->delete();
            },
            'no user_accounts row' => function ($u, $a) use ($role) {
                $this->enroll($u, $a, $role);
                DB::table('user_accounts')->where('user_id', $u->id)->delete();
            },
            'inactive account' => function ($u, $a) use ($role) {
                $this->enroll($u, $a, $role);
                DB::table('accounts')->where('id', $a->id)->update(['status' => 'inactive']);
            },
            'inactive user' => function ($u, $a) use ($role) {
                $this->enroll($u, $a, $role);
                DB::table('users')->where('id', $u->id)->update(['status' => 'inactive']);
            },
        ];

        foreach ($cases as $name => $setup) {
            $account = $this->makeAccount();
            $user = $this->makeUser();
            $setup($user->refresh(), $account);

            $service = $this->service();
            $this->assertFalse($service->can($user->refresh(), 'farms.view', $account->id), $name);
            $this->assertNull($service->membership($user, $account->id), $name);
        }
    }

    public function test_manage_implies_only_ordinary_actions_never_sensitive_ones(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['farms.manage', 'members.manage', 'manage_users']);
        $service = $this->service();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->assertTrue($service->can($user, "farms.{$action}", $account->id), $action);
        }
        $this->assertFalse($service->can($user, 'farms.export', $account->id), 'export is sensitive');
        $this->assertFalse($service->can($user, 'farms.approve', $account->id), 'approve is sensitive');
        $this->assertFalse($service->can($user, 'animals.view', $account->id), 'other modules unaffected');

        $this->assertTrue($service->can($user, 'members.view', $account->id));
        $this->assertTrue($service->can($user, 'members.edit', $account->id));
        $this->assertFalse($service->can($user, 'members.assign_roles', $account->id), 'changing roles needs its own grant');
    }

    public function test_legacy_manage_users_maps_to_members_manage_without_role_assignment(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['manage_users']);

        $this->assertTrue($this->service()->can($user, 'members.manage', $account->id));
        $this->assertFalse($this->service()->can($user, 'members.assign_roles', $account->id));
    }

    public function test_financial_modules_never_inherit_delete_from_manage(): void
    {
        $catalog = app(PermissionCatalog::class);

        foreach (['accounting', 'payroll', 'loans', 'wallets'] as $module) {
            $codes = $catalog->expand(["{$module}.manage"]);
            $this->assertContains("{$module}.edit", $codes);
            $this->assertNotContains("{$module}.delete", $codes, $module);
            $this->assertNotContains("{$module}.approve", $codes, $module);
            $this->assertNotContains("{$module}.export", $codes, $module);
        }
    }

    public function test_permissions_do_not_leak_between_accounts(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $user = $this->memberOf($a, ['farms.view']);

        $this->assertTrue($this->service()->can($user, 'farms.view', $a->id));
        $this->assertFalse($this->service()->can($user, 'farms.view', $b->id));
    }

    public function test_legacy_jsonb_permissions_are_ignored(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['farms.view']);
        DB::table('user_accounts')->where('user_id', $user->id)->update(['permissions' => json_encode(['farms.delete', 'can_manage' => true])]);

        $this->assertFalse($this->service()->can($user, 'farms.delete', $account->id));
    }

    public function test_platform_codes_count_only_in_an_admin_type_account(): void
    {
        $role = $this->makeRole('sysadmin', ['platform.accounts.view', 'farms.view']);

        $tenant = $this->makeAccount(['type' => 'tenant']);
        $adminTenant = $this->makeUser();
        $this->enroll($adminTenant, $tenant, $role);
        $this->assertSame([], $this->service()->platformPermissions($adminTenant), 'system_admin-like role in a tenant account is not platform-level');
        $this->assertTrue($this->service()->can($adminTenant, 'farms.view', $tenant->id), 'but it still works as an account role');
        $this->assertFalse($this->service()->can($adminTenant, 'platform.accounts.view', $tenant->id), 'platform codes never appear as account permissions');

        $platformAccount = $this->makeAccount(['type' => 'admin']);
        $platformAdmin = $this->makeUser();
        $this->enroll($platformAdmin, $platformAccount, $role);
        $this->assertSame(['platform.accounts.view'], $this->service()->platformPermissions($platformAdmin));
    }

    public function test_platform_permission_requires_valid_assignment_in_the_admin_account(): void
    {
        $role = $this->makeRole('op', ['platform.accounts.view']);
        $platformAccount = $this->makeAccount(['type' => 'admin']);
        $user = $this->makeUser();
        $this->enroll($user, $platformAccount, $role, 'active', 'inactive');

        $this->assertFalse($this->service()->platformCan($user, 'platform.accounts.view'));
    }

    public function test_accessible_accounts_lists_only_valid_assignments(): void
    {
        $role = $this->makeRole('r', ['farms.view']);
        $ok = $this->makeAccount();
        $off = $this->makeAccount();
        $user = $this->makeUser();
        $this->enroll($user, $ok, $role);
        $this->enroll($user, $off, $role, 'active', 'inactive');

        $this->assertSame([$ok->id], $this->service()->accessibleAccounts($user)->pluck('id')->all());
    }
}
