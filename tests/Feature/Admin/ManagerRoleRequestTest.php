<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\MccOnboardingSubmission;
use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use Database\Seeders\FarmOwnerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * D11: a member of an onboarded MCC may ASK for the manager role. Nothing is promoted automatically; a platform administrator answers,
 * cannot answer for an account they belong to, and every step is audited. farm_owner stays a separate request.
 */
class ManagerRoleRequestTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private PlatformRole $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supplier = PlatformRole::query()->forceCreate(['slug' => 'supplier', 'name' => 'Supplier', 'is_active' => true, 'is_assignable' => false]);
        $manager = PlatformRole::query()->forceCreate(['slug' => 'manager', 'name' => 'Manager', 'is_active' => true, 'is_assignable' => true]);

        foreach (['orders.view', 'view_sales'] as $code) {
            $permission = PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => $code]);
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $this->supplier->id, 'platform_permission_id' => $permission->id]);
            DB::table('platform_role_permissions')->insert(['platform_role_id' => $manager->id, 'platform_permission_id' => $permission->id]);
        }

        $this->seed(FarmOwnerRoleSeeder::class);
    }

    /** An imported MCC: approved onboarding record, its only member holds the supplier role. */
    private function mcc(string $phone = '0788000111', string $recorded = '0788000111'): array
    {
        $account = $this->makeAccount(['type' => 'tenant', 'name' => 'Imported MCC']);
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['phone' => $phone]);
        $this->enroll($user, $account, $this->supplier);
        MccOnboardingSubmission::create(['submission_code' => 'MCC-M'.random_int(100, 999), 'business_name' => 'Imported MCC', 'manager_first_name' => 'A', 'manager_last_name' => 'B', 'manager_phone' => $recorded, 'manager_id_number' => '1199880033333333', 'final_decision' => 'Pass', 'section_payload' => [], 'linked_account_id' => $account->id, 'review_status' => 'approved']);

        return [$user, $account];
    }

    private function ask($user, $account, string $role = 'manager')
    {
        return $this->inAccount($user, $account)->post('/account/role-request', ['role' => $role, 'note' => 'I run this MCC']);
    }

    private function roleOf($user, $account): string
    {
        return (string) DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', 'ua.platform_role_id')->where('ua.user_id', $user->id)->where('ua.account_id', $account->id)->value('r.slug');
    }

    private function requestId(): string
    {
        return (string) $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.created')->latest('created_at')->value('id'));
    }

    private function answer($admin, string $id, array $data)
    {
        return $this->inAccount($admin, Account::query()->where('type', 'admin')->firstOrFail())->post('/platform/role-requests/'.$id, $data);
    }

    public function test_nobody_is_promoted_automatically_and_the_member_is_offered_manager_and_farm_owner_separately(): void
    {
        [$user, $account] = $this->mcc();

        $this->assertSame('supplier', $this->roleOf($user, $account));
        $this->inAccount($user, $account)->get('/account/role-request')->assertOk()->assertSee('Manager')->assertSee('Farm owner');
        $this->ask($user, $account)->assertSessionHasNoErrors();
        $this->assertSame('supplier', $this->roleOf($user, $account), 'asking changes nothing');
        $this->assertSame(0, $this->unscoped(fn () => AuditLog::query()->whereIn('action', ['role_assigned', 'role_request.approved'])->count()));
    }

    public function test_manager_is_not_offered_outside_an_mcc_or_when_a_manager_already_exists(): void
    {
        $farm = $this->makeAccount(['type' => 'tenant', 'name' => 'Plain Farm']);
        $farmer = $this->makeUser();
        DB::table('users')->where('id', $farmer->id)->update(['account_type' => 'farmer']);
        $this->enroll($farmer, $farm, $this->supplier);
        $this->ask($farmer, $farm)->assertSessionHasErrors('role');
        $this->ask($farmer, $farm, 'farm_owner')->assertSessionHasNoErrors();

        [$member, $account] = $this->mcc();
        $boss = $this->makeUser();
        $this->enroll($boss, $account, PlatformRole::query()->where('slug', 'manager')->firstOrFail());
        $this->ask($member, $account)->assertSessionHasErrors('role');
    }

    public function test_a_platform_administrator_approves_and_the_decision_is_audited_with_the_onboarding_evidence(): void
    {
        [$user, $account] = $this->mcc();
        $admin = $this->platformUser(['platform.users.manage']);
        $this->ask($user, $account);
        $id = $this->requestId();

        $this->inAccount($admin, Account::query()->where('type', 'admin')->firstOrFail())->get('/platform/role-requests')->assertOk()->assertSee(__('admin.role_request.match_match'));
        $this->answer($admin, $id, ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertSame('manager', $this->roleOf($user, $account));
        $log = $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.approved')->firstOrFail());
        $this->assertSame('match', $log->changes['onboarding_match']);
        $this->assertSame($account->id, $log->changes['account_id']);
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_assigned')->count()));
    }

    public function test_a_requester_who_is_not_the_onboarding_manager_needs_a_written_reason_to_be_approved(): void
    {
        [$user, $account] = $this->mcc('0788999888', '0788000111');
        $admin = $this->platformUser(['platform.users.manage']);
        $this->ask($user, $account);
        $id = $this->requestId();

        $this->answer($admin, $id, ['decision' => 'approve'])->assertSessionHasErrors('reason');
        $this->assertSame('supplier', $this->roleOf($user, $account));
        $this->answer($admin, $id, ['decision' => 'approve', 'reason' => 'Confirmed by phone with the cooperative'])->assertSessionHasNoErrors();
        $this->assertSame('manager', $this->roleOf($user, $account));
    }

    public function test_a_platform_user_cannot_answer_for_an_account_they_belong_to_or_their_own_request(): void
    {
        [$user, $account] = $this->mcc();
        $admin = $this->platformUser(['platform.users.manage']);
        $this->enroll($admin, $account, $this->supplier);
        $this->ask($user, $account);
        $id = $this->requestId();

        $this->answer($admin, $id, ['decision' => 'approve'])->assertSessionHasErrors('request');
        $this->assertSame('supplier', $this->roleOf($user, $account));
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.self_decision_refused')->count()));

        $this->unscoped(fn () => DB::table('user_accounts')->where('user_id', $admin->id)->where('account_id', $account->id)->delete());
        $this->ask($admin, $account)->assertSessionHasNoErrors();
    }

    public function test_the_request_is_rechecked_when_answered_and_declining_needs_a_reason(): void
    {
        [$user, $account] = $this->mcc();
        $admin = $this->platformUser(['platform.users.manage']);
        $this->ask($user, $account);
        $id = $this->requestId();

        $boss = $this->makeUser();
        $this->enroll($boss, $account, PlatformRole::query()->where('slug', 'manager')->firstOrFail());
        $this->answer($admin, $id, ['decision' => 'approve'])->assertSessionHasErrors('request');
        $this->assertSame('supplier', $this->roleOf($user, $account));

        $this->answer($admin, $id, ['decision' => 'decline'])->assertSessionHasErrors('reason');
        $this->answer($admin, $id, ['decision' => 'decline', 'reason' => 'Already has a manager'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'role_request.declined')->count()));
    }

    public function test_a_person_without_platform_rights_cannot_answer(): void
    {
        [$user, $account] = $this->mcc();
        $this->ask($user, $account);
        $this->inAccount($user, $account)->post('/platform/role-requests/'.$this->requestId(), ['decision' => 'approve'])->assertForbidden();
        $this->assertSame('supplier', $this->roleOf($user, $account));
    }
}
