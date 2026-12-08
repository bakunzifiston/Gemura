<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use Database\Seeders\FarmOwnerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * The farm-owner role exists but is never handed out: a member asks, an authorised person answers, every step is audited.
 */
class RoleRequestTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private PlatformRole $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supplier = PlatformRole::query()->forceCreate(['slug' => 'supplier', 'name' => 'Supplier', 'is_active' => true, 'is_assignable' => false]);

        foreach (['orders.view', 'orders.create', 'view_sales'] as $code) {
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->supplier->id, 'platform_permission_id' => PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => $code])->id]);
        }

        $this->seed(FarmOwnerRoleSeeder::class);
    }

    private function farmer(): array
    {
        $account = $this->makeAccount(['type' => 'tenant', 'name' => 'Farm']);
        $user = $this->makeUser();
        $this->enroll($user, $account, $this->supplier);

        return [$user, $account];
    }

    private function request($user, $account, string $role = 'farm_owner', string $note = 'I run my own farm')
    {
        return $this->inAccount($user, $account)->post('/account/role-request', ['role' => $role, 'note' => $note]);
    }

    private function roleOf($user, $account): string
    {
        return (string) DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', 'ua.platform_role_id')->where('ua.user_id', $user->id)->where('ua.account_id', $account->id)->value('r.slug');
    }

    private function openRequestId(): string
    {
        return (string) $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.created')->latest('created_at')->value('id'));
    }

    public function test_the_role_is_defined_as_a_superset_of_supplier_and_assigned_to_nobody(): void
    {
        $role = PlatformRole::query()->where('slug', 'farm_owner')->firstOrFail();
        $codes = DB::table('platform_role_permissions as rp')->join('platform_permissions as p', 'p.id', 'rp.platform_permission_id')->where('rp.platform_role_id', $role->id)->pluck('p.code')->all();

        foreach (['farms.manage', 'milk_production.manage', 'create_sales', 'update_sales', 'accounting.view', 'orders.view', 'view_sales'] as $code) {
            $this->assertContains($code, $codes);
        }

        foreach (['payroll.manage', 'payroll.approve', 'loans.manage', 'accounting.manage', 'accounting.reverse', 'members.assign_roles', 'members.manage'] as $code) {
            $this->assertNotContains($code, $codes);
        }

        $this->assertSame(0, DB::table('user_accounts')->where('platform_role_id', $role->id)->count(), 'nobody holds it automatically');
        $this->seed(FarmOwnerRoleSeeder::class);
        $this->assertSame(1, PlatformRole::query()->where('slug', 'farm_owner')->count(), 'idempotent');
        $this->assertCount(count($codes), DB::table('platform_role_permissions')->where('platform_role_id', $role->id)->get());
    }

    public function test_a_member_asks_the_platform_is_told_and_nothing_changes_yet(): void
    {
        [$user, $account] = $this->farmer();
        $admin = $this->platformUser(['platform.users.manage']);

        $this->inAccount($user, $account)->get('/account/role-request')->assertOk()->assertSee('Farm owner');
        $this->request($user, $account)->assertSessionHasNoErrors();

        $this->assertSame('supplier', $this->roleOf($user, $account), 'asking changes nothing');
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.created')->count()));
        $this->assertSame(1, $this->unscoped(fn () => Notification::query()->where('user_id', $admin->id)->count()));
        $this->request($user, $account)->assertSessionHasErrors('role');
    }

    public function test_only_requestable_roles_and_only_inside_your_own_account(): void
    {
        [$user, $account] = $this->farmer();
        [, $other] = $this->farmer();
        $this->makeRole('admin-like', ['accounting.manage']);
        DB::table('platform_roles')->where('slug', 'like', 'admin-like%')->update(['slug' => 'admin']);

        $this->request($user, $account, 'admin')->assertSessionHasErrors('role');
        $this->inAccount($user, $other)->post('/account/role-request', ['role' => 'farm_owner'])->assertRedirect();
        $this->assertSame(0, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.created')->count()), 'not a member of that account');
    }

    public function test_a_platform_administrator_approves_and_the_person_really_gains_the_access(): void
    {
        [$user, $account] = $this->farmer();
        $admin = $this->platformUser(['platform.users.manage', 'platform.users.view']);
        $platform = $this->unscoped(fn () => DB::table('accounts')->where('type', 'admin')->first());
        $this->inAccount($user, $account)->get('/milk-production/create')->assertForbidden();
        $this->request($user, $account);

        $this->inAccount($admin, Account::query()->find($platform->id))->get('/platform/role-requests')->assertOk()->assertSee('Farm');
        $this->inAccount($admin, Account::query()->find($platform->id))->post('/platform/role-requests/'.$this->openRequestId(), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertSame('farm_owner', $this->roleOf($user, $account));
        $this->inAccount($user, $account)->get('/milk-production/create')->assertOk();
        $this->assertSame(['role_request.approved'], $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.approved')->pluck('action')->all()));
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_assigned')->count()));
        $this->assertSame(1, $this->unscoped(fn () => Notification::query()->where('user_id', $user->id)->count()));
        $this->inAccount($user, $account)->get('/account/role-request')->assertOk()->assertDontSee('Waiting');
    }

    public function test_declining_needs_a_reason_and_leaves_the_role_unchanged(): void
    {
        [$user, $account] = $this->farmer();
        $admin = $this->platformUser(['platform.users.manage']);
        $platform = Account::query()->where('type', 'admin')->firstOrFail();
        $this->request($user, $account);
        $id = $this->openRequestId();

        $this->inAccount($admin, $platform)->post("/platform/role-requests/{$id}", ['decision' => 'decline'])->assertSessionHasErrors('reason');
        $this->inAccount($admin, $platform)->post("/platform/role-requests/{$id}", ['decision' => 'decline', 'reason' => 'Not a farmer'])->assertSessionHasNoErrors();

        $this->assertSame('supplier', $this->roleOf($user, $account));
        $this->inAccount($admin, $platform)->post("/platform/role-requests/{$id}", ['decision' => 'approve'])->assertSessionHasErrors('request');
    }

    public function test_only_platform_administrators_answer_and_an_approval_never_removes_access(): void
    {
        [$user, $account] = $this->farmer();
        $this->request($user, $account);
        $id = $this->openRequestId();

        $this->inAccount($user, $account)->get('/platform/role-requests')->assertForbidden();
        $this->inAccount($user, $account)->post("/platform/role-requests/{$id}", ['decision' => 'approve'])->assertForbidden();
        $this->assertSame('supplier', $this->roleOf($user, $account));

        // a member whose current role holds something farm_owner lacks cannot be "approved down"
        $extra = PlatformPermission::query()->firstOrCreate(['code' => 'payroll.approve'], ['name' => 'payroll.approve']);
        DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->supplier->id, 'platform_permission_id' => $extra->id]);
        $admin = $this->platformUser(['platform.users.manage']);
        $this->inAccount($admin, Account::query()->where('type', 'admin')->firstOrFail())->post("/platform/role-requests/{$id}", ['decision' => 'approve'])->assertSessionHasErrors('request');
        $this->assertSame('supplier', $this->roleOf($user, $account));
    }
}
