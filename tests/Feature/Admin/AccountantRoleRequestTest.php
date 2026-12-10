<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\MccOnboardingSubmission;
use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * D2 payroll (Option A): `accountant`, the role that may authorize payroll payments, is requestable by a member of an MCC only.
 * Nothing is assigned automatically; a platform administrator answers every request and always gives a reason.
 */
class AccountantRoleRequestTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private PlatformRole $supplier;

    private PlatformRole $accountant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supplier = PlatformRole::query()->forceCreate(['slug' => 'supplier', 'name' => 'Supplier', 'is_active' => true, 'is_assignable' => false]);
        $this->accountant = PlatformRole::query()->forceCreate(['slug' => 'accountant', 'name' => 'Accountant', 'is_active' => true, 'is_assignable' => true]);

        foreach (['orders.view', 'view_sales'] as $code) {
            $permission = PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => $code]);
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->supplier->id, 'platform_permission_id' => $permission->id]);
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->accountant->id, 'platform_permission_id' => $permission->id]);
        }

        $approve = PlatformPermission::query()->firstOrCreate(['code' => 'payroll.approve'], ['name' => 'payroll.approve']);
        DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->accountant->id, 'platform_permission_id' => $approve->id]);
    }

    private function mcc(string $name = 'Imported MCC'): array
    {
        $account = $this->makeAccount(['type' => 'tenant', 'name' => $name]);
        $user = $this->makeUser();
        $this->enroll($user, $account, $this->supplier);
        MccOnboardingSubmission::create(['submission_code' => 'MCC-A'.random_int(1000, 9999), 'business_name' => $name, 'manager_first_name' => 'A', 'manager_last_name' => 'B', 'manager_phone' => '0788000111', 'manager_id_number' => '1199880033333333', 'final_decision' => 'Pass', 'section_payload' => [], 'linked_account_id' => $account->id, 'review_status' => 'approved']);

        return [$user, $account];
    }

    private function ask($user, $account)
    {
        return $this->inAccount($user, $account)->post('/account/role-request', ['role' => 'accountant', 'note' => 'I keep the books']);
    }

    private function roleOf($user, $account): string
    {
        return (string) DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', 'ua.platform_role_id')->where('ua.user_id', $user->id)->where('ua.account_id', $account->id)->value('r.slug');
    }

    private function requestId(): string
    {
        return (string) $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.created')->orderByDesc('id')->value('id'));
    }

    private function answer($admin, string $id, array $data)
    {
        return $this->inAccount($admin, Account::query()->where('type', 'admin')->firstOrFail())->post('/platform/role-requests/'.$id, $data);
    }

    public function test_a_member_of_an_mcc_can_ask_for_accountant_and_nothing_changes_until_it_is_answered(): void
    {
        [$user, $account] = $this->mcc();

        $this->inAccount($user, $account)->get('/account/role-request')->assertOk()->assertSee('Accountant');
        $this->ask($user, $account)->assertSessionHasNoErrors();

        $this->assertSame('supplier', $this->roleOf($user, $account), 'asking never promotes');
        $this->assertSame(0, $this->unscoped(fn () => AuditLog::query()->whereIn('action', ['role_assigned', 'role_request.approved'])->count()));
        $this->ask($user, $account)->assertSessionHasErrors('role');
    }

    public function test_accountant_is_not_offered_outside_an_mcc_or_to_someone_who_would_lose_access(): void
    {
        $farm = $this->makeAccount(['type' => 'tenant', 'name' => 'Plain Farm']);
        $farmer = $this->makeUser(['account_type' => 'farmer']);
        $this->enroll($farmer, $farm, $this->supplier);
        $this->ask($farmer, $farm)->assertSessionHasErrors('role');

        [, $account] = $this->mcc('Another MCC');
        $boss = $this->makeUser();
        $manager = PlatformRole::query()->forceCreate(['slug' => 'manager', 'name' => 'Manager', 'is_active' => true, 'is_assignable' => true]);
        $extra = PlatformPermission::query()->firstOrCreate(['code' => 'members.manage'], ['name' => 'members.manage']);
        DB::table('platform_role_permissions')->insert(['platform_role_id' => $manager->id, 'platform_permission_id' => $extra->id]);
        $this->enroll($boss, $account, $manager);
        $this->ask($boss, $account)->assertSessionHasErrors('role');
    }

    public function test_only_a_platform_administrator_approves_and_always_with_a_reason(): void
    {
        [$user, $account] = $this->mcc();
        $this->ask($user, $account);
        $id = $this->requestId();
        $admin = $this->platformUser(['platform.users.manage']);

        $this->answer($admin, $id, ['decision' => 'approve'])->assertSessionHasErrors('reason');
        $this->assertSame('supplier', $this->roleOf($user, $account));

        $this->answer($admin, $id, ['decision' => 'approve', 'reason' => 'Confirmed by phone with the cooperative'])->assertSessionHasNoErrors();
        $this->assertSame('accountant', $this->roleOf($user, $account));
        $this->assertSame('Confirmed by phone with the cooperative', $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.approved')->firstOrFail())->changes['reason']);
    }

    public function test_the_requester_an_account_member_and_a_plain_user_cannot_answer(): void
    {
        [$user, $account] = $this->mcc();
        $this->ask($user, $account);
        $id = $this->requestId();
        $viewer = $this->platformUser(['platform.users.view']);

        $this->answer($user, $id, ['decision' => 'approve', 'reason' => 'myself'])->assertForbidden();
        $this->answer($viewer, $id, ['decision' => 'approve', 'reason' => 'no permission'])->assertForbidden();

        $insider = $this->platformUser(['platform.users.manage']);
        $this->enroll($insider, $account, $this->supplier);
        $this->answer($insider, $id, ['decision' => 'approve', 'reason' => 'I belong here'])->assertSessionHasErrors('request');
        $this->assertSame('supplier', $this->roleOf($user, $account));
    }

    public function test_the_same_person_can_be_accountant_of_several_mccs_and_each_is_decided_on_its_own(): void
    {
        [$user, $first] = $this->mcc('First MCC');
        [, $second] = $this->mcc('Second MCC');
        $this->enroll($user, $second, $this->supplier);
        $admin = $this->platformUser(['platform.users.manage']);

        $this->ask($user, $first);
        $this->answer($admin, $this->requestId(), ['decision' => 'approve', 'reason' => 'Verified for the first MCC'])->assertSessionHasNoErrors();

        $this->assertSame('accountant', $this->roleOf($user, $first));
        $this->assertSame('supplier', $this->roleOf($user, $second), 'the second MCC is untouched until its own request is approved');

        $this->ask($user, $second)->assertSessionHasNoErrors();
        $this->answer($admin, $this->requestId(), ['decision' => 'approve', 'reason' => 'Verified for the second MCC'])->assertSessionHasNoErrors();
        $this->assertSame(['accountant', 'accountant'], [$this->roleOf($user, $first), $this->roleOf($user, $second)]);
    }
}
