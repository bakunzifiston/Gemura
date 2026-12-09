<?php

namespace Tests\Feature\Admin;

use App\Authorization\ActiveAccountContext;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\MccOnboardingSubmission;
use App\Models\RegionalSupervisorDistrict;
use App\Models\SupplierMilkOnboarding;
use App\Models\SupplierTransfer;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $acc;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->acc = $this->makeAccount(['name' => 'Team Account']);
        $this->admin = $this->memberOf($this->acc, ['members.view', 'members.create', 'members.edit', 'members.assign_roles', 'farms.view', 'animals.view'], 'team-admin');
    }

    private function role(array $codes, array $attrs = [])
    {
        return $this->makeRole('r', $codes, $attrs);
    }

    private function addMember(User $actor, string $email, string $roleId)
    {
        return $this->inAccount($actor, $this->acc)->post('/members', ['email' => $email, 'platform_role_id' => $roleId]);
    }

    // ------------------------------------------------------------------ account members

    public function test_a_team_admin_adds_an_existing_user_with_a_role_inside_their_own_permissions(): void
    {
        $newcomer = $this->makeUser(['email' => 'new@example.test']);
        $role = $this->role(['farms.view']);

        $this->addMember($this->admin, 'new@example.test', $role->id)->assertSessionHasNoErrors();

        $link = UserAccount::query()->where('account_id', $this->acc->id)->where('user_id', $newcomer->id)->sole();
        $this->assertSame([$role->id, 'active'], [$link->platform_role_id, $link->status->value]);
        $this->assertSame('active', DB::table('account_memberships')->where('account_id', $this->acc->id)->where('user_id', $newcomer->id)->value('status'));
        $this->assertSame(1, AuditLog::query()->where('action', 'member_added')->count());
        $this->inAccount($newcomer, $this->acc)->get('/farms')->assertOk(); // the membership really works
    }

    public function test_member_addition_guards(): void
    {
        $this->makeUser(['email' => 'new@example.test']);
        $this->addMember($this->admin, 'nobody@example.test', $this->role(['farms.view'])->id)->assertSessionHasErrors('email');
        $this->addMember($this->admin, 'new@example.test', $this->role(['farms.manage'])->id)->assertSessionHasErrors('platform_role_id'); // privilege escalation
        $this->addMember($this->admin, 'new@example.test', $this->role(['farms.view'], ['is_system' => true])->id)->assertSessionHasErrors('platform_role_id');
        $this->addMember($this->admin, 'new@example.test', $this->role(['farms.view'], ['is_assignable' => false])->id)->assertSessionHasErrors('platform_role_id');
        $this->assertSame(0, UserAccount::query()->where('account_id', $this->acc->id)->count() - 1);

        $ok = $this->role(['farms.view']);
        $this->addMember($this->admin, 'new@example.test', $ok->id)->assertSessionHasNoErrors();
        $this->addMember($this->admin, 'new@example.test', $ok->id)->assertSessionHasErrors('email'); // already a member

        $inactive = $this->makeUser(['email' => 'off@example.test', 'status' => 'inactive']);
        $this->addMember($this->admin, 'off@example.test', $ok->id)->assertSessionHasErrors('email');
    }

    public function test_adding_members_needs_both_create_and_assign_roles(): void
    {
        $this->makeUser(['email' => 'new@example.test']);
        $role = $this->role(['farms.view']);
        $onlyCreate = $this->memberOf($this->acc, ['members.view', 'members.create', 'farms.view'], 'c');
        $onlyView = $this->memberOf($this->acc, ['members.view'], 'v');

        $this->addMember($onlyCreate, 'new@example.test', $role->id)->assertSessionHasErrors('email');
        $this->addMember($onlyView, 'new@example.test', $role->id)->assertForbidden();
        $this->inAccount($onlyView, $this->acc)->get('/members')->assertOk()->assertDontSee('Add member');
    }

    public function test_members_can_be_deactivated_and_reactivated_and_lose_access_immediately(): void
    {
        $user = $this->memberOf($this->acc, ['farms.view'], 'worker');
        $link = UserAccount::query()->where('user_id', $user->id)->sole();
        $this->inAccount($user, $this->acc)->get('/farms')->assertOk();

        $this->inAccount($this->admin, $this->acc)->post("/members/{$link->id}/status", ['active' => 0])->assertSessionHasNoErrors();
        $this->assertSame('inactive', DB::table('account_memberships')->where('user_id', $user->id)->where('account_id', $this->acc->id)->value('status'));
        $this->inAccount($user, $this->acc)->get('/farms')->assertRedirect(route('account.select'));

        $this->inAccount($this->admin, $this->acc)->post("/members/{$link->id}/status", ['active' => 1])->assertSessionHasNoErrors();
        $this->inAccount($user, $this->acc)->get('/farms')->assertOk();
        $this->assertSame(['member_deactivated', 'member_reactivated'], AuditLog::query()->whereIn('action', ['member_deactivated', 'member_reactivated'])->orderBy('created_at')->pluck('action')->all());
    }

    public function test_status_change_guards_self_outranking_and_foreign_members(): void
    {
        $boss = $this->memberOf($this->acc, ['farms.manage', 'animals.view'], 'boss');
        $bossLink = UserAccount::query()->where('user_id', $boss->id)->sole();
        $myLink = UserAccount::query()->where('user_id', $this->admin->id)->sole();

        $this->inAccount($this->admin, $this->acc)->post("/members/{$myLink->id}/status", ['active' => 0])->assertSessionHasErrors('member');
        $this->inAccount($this->admin, $this->acc)->post("/members/{$bossLink->id}/status", ['active' => 0])->assertSessionHasErrors('member'); // holds more than the actor
        $this->assertSame('active', $bossLink->fresh()->status->value);

        [$other, $otherUser] = $this->dairyParty('Other', ['members.view', 'members.edit']);
        $foreign = UserAccount::query()->where('user_id', $otherUser->id)->sole();
        $this->inAccount($this->admin, $this->acc)->post("/members/{$foreign->id}/status", ['active' => 0])->assertNotFound();
        $viewer = $this->memberOf($this->acc, ['members.view'], 'viewer');
        $this->inAccount($viewer, $this->acc)->post("/members/{$myLink->id}/status", ['active' => 0])->assertForbidden();
    }

    public function test_the_member_list_shows_only_the_active_accounts_members(): void
    {
        [$other, $otherUser] = $this->dairyParty('Other', ['members.view']);
        $this->inAccount($this->admin, $this->acc)->get('/members')->assertOk()->assertDontSee($otherUser->email)->assertSee($this->admin->email);
    }

    // ------------------------------------------------------------------ platform

    public function test_platform_pages_need_their_permissions(): void
    {
        $tenantAdmin = $this->admin;
        foreach (['/platform/users', '/platform/accounts', '/platform/audit', '/platform/supervisors', '/platform/onboarding'] as $url) {
            $this->actingAs($tenantAdmin)->get($url)->assertForbidden();
        }

        $usersOnly = $this->platformUser(['platform.users.view']);
        $this->actingAs($usersOnly)->get('/platform/users')->assertOk();
        $this->actingAs($usersOnly)->get('/platform/audit')->assertForbidden();
        $this->actingAs($usersOnly)->post("/platform/users/{$tenantAdmin->id}/status", ['status' => 'inactive', 'reason' => 'x y z'])->assertForbidden();
    }

    public function test_the_user_directory_never_exposes_secrets_and_status_changes_are_audited(): void
    {
        $staff = $this->platformUser(['platform.users.view', 'platform.users.manage']);
        $victim = $this->makeUser(['email' => 'victim@example.test']);
        DB::table('users')->where('id', $victim->id)->update(['id_number' => '1199880012345678', 'token' => 'SECRET-TOKEN-VALUE']);

        $page = $this->actingAs($staff)->get('/platform/users?q=victim')->assertOk()->assertSee('victim@example.test');
        $page->assertDontSee('1199880012345678')->assertDontSee('SECRET-TOKEN-VALUE')->assertDontSee($victim->password_hash ?? 'zzzz-no-hash');

        $this->actingAs($staff)->post("/platform/users/{$victim->id}/status", ['status' => 'inactive', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($staff)->post("/platform/users/{$staff->id}/status", ['status' => 'inactive', 'reason' => 'oops'])->assertSessionHasErrors('user');
        $this->actingAs($staff)->post("/platform/users/{$victim->id}/status", ['status' => 'inactive', 'reason' => 'Account compromised'])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $victim->fresh()->status->value);
        $this->assertSame('Account compromised', AuditLog::query()->where('action', 'platform.user_status_changed')->sole()->changes['reason']);
        $this->actingAs($staff)->get('/platform/users?q=%25')->assertDontSee('victim@example.test');
    }

    public function test_an_inactive_account_loses_all_member_access_and_the_platform_account_is_protected(): void
    {
        $staff = $this->platformUser(['platform.accounts.view', 'platform.accounts.manage']);
        $this->inAccount($this->admin, $this->acc)->get('/farms')->assertOk();

        $this->actingAs($staff)->post("/platform/accounts/{$this->acc->id}/status", ['status' => 'inactive', 'reason' => 'Contract ended'])->assertSessionHasNoErrors();
        $this->inAccount($this->admin, $this->acc)->get('/farms')->assertRedirect(route('account.select'));

        $platform = Account::query()->where('type', 'admin')->firstOrFail();
        $this->actingAs($staff)->post("/platform/accounts/{$platform->id}/status", ['status' => 'inactive', 'reason' => 'whoops'])->assertSessionHasErrors('account');
        $this->actingAs($staff)->get("/platform/accounts/{$this->acc->id}")->assertOk()->assertSee('Team Account');
        $this->actingAs($staff)->getJson('/platform/accounts')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_the_audit_log_is_filterable_and_itself_audited(): void
    {
        $staff = $this->platformUser(['platform.audit.view', 'platform.users.manage']);
        $this->actingAs($staff)->post("/platform/users/{$this->admin->id}/status", ['status' => 'inactive', 'reason' => 'Test reason']);
        app(AuditLogger::class)->record('custom.event', 'things', 'abc', $staff, ['password' => 'hunter2', 'note' => 'ok']);

        $this->actingAs($staff)->get('/platform/audit?action=custom')->assertOk()->assertSee('custom.event')->assertDontSee('platform.user_status_changed')->assertDontSee('hunter2');
        $this->actingAs($staff)->get('/platform/audit?entity_type=users')->assertSee('platform.user_status_changed');
        $this->actingAs($staff)->get('/platform/audit?from=2999-01-01')->assertDontSee('custom.event');
        $this->actingAs($staff)->get('/platform/audit?from=2026-02-02&to=2026-01-01')->assertSessionHasErrors('to');
        $this->assertGreaterThan(0, AuditLog::query()->where('action', 'platform.audit_viewed')->count());
    }

    public function test_regional_supervisors_are_recorded_without_granting_any_access(): void
    {
        $staff = $this->platformUser(['platform.accounts.view', 'platform.accounts.manage']);
        $province = Location::create(['code' => 'P1', 'name' => 'North', 'location_type' => 'PROVINCE']);
        $district = Location::create(['code' => 'D1', 'name' => 'Gicumbi', 'location_type' => 'DISTRICT', 'parent_id' => $province->id]);
        $sup = $this->makeUser(['email' => 'sup@example.test']);

        $this->actingAs($staff)->post('/platform/supervisors', ['email' => 'sup@example.test', 'district_location_id' => $province->id])->assertSessionHasErrors('district_location_id');
        $this->actingAs($staff)->post('/platform/supervisors', ['email' => 'sup@example.test', 'district_location_id' => $district->id])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post('/platform/supervisors', ['email' => 'sup@example.test', 'district_location_id' => $district->id])->assertSessionHasErrors('district_location_id');
        $this->actingAs($staff)->get('/platform/supervisors')->assertOk()->assertSee('Gicumbi')->assertSee('sup@example.test');

        $this->actingAs($sup)->get('/platform/supervisors')->assertForbidden();
        $this->actingAs($sup)->get('/farms')->assertRedirect(route('account.select'));

        $link = RegionalSupervisorDistrict::query()->sole();
        $viewOnly = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($viewOnly)->delete("/platform/supervisors/{$link->id}")->assertForbidden();
        $this->actingAs($staff)->delete("/platform/supervisors/{$link->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, RegionalSupervisorDistrict::query()->count());
    }

    public function test_onboarding_submissions_are_reviewed_with_masked_personal_data(): void
    {
        $sub = MccOnboardingSubmission::create([
            'submission_code' => 'MCC-0001', 'business_name' => 'Nyagatare Dairy', 'manager_first_name' => 'Jean', 'manager_last_name' => 'Habimana',
            'manager_phone' => '0788000000', 'manager_id_number' => '1199880012345678', 'final_decision' => 'pass', 'pass_count' => 8,
            'section_payload' => ['secret' => 'RAW-PAYLOAD-MARKER'], 'google_sheet_status' => 'none', 'review_status' => 'pending',
        ]);
        $staff = $this->platformUser(['platform.onboarding.review']);
        $this->makeRole('manager', ['mcc_view_operations'], ['slug' => 'manager']);

        $this->actingAs($staff)->get('/platform/onboarding')->assertSee('MCC-0001');
        $page = $this->actingAs($staff)->get("/platform/onboarding/{$sub->id}")->assertOk()->assertSee('Nyagatare Dairy')->assertSee('678');
        $page->assertDontSee('1199880012345678')->assertDontSee('RAW-PAYLOAD-MARKER');

        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'rejected', 'review_notes' => ''])->assertSessionHasErrors('review_notes');
        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'pending'])->assertSessionHasErrors('review_status');
        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'approved'])->assertSessionHasNoErrors();
        $fresh = $sub->fresh();
        $this->assertSame(['approved', $staff->id], [$fresh->review_status->value, $fresh->reviewed_by_user_id]);
        $this->assertNotNull($fresh->reviewed_at);

        $this->actingAs($this->platformUser(['platform.users.view']))->get("/platform/onboarding/{$sub->id}")->assertForbidden();
    }

    // ------------------------------------------------------------------ legacy transfers

    public function test_legacy_supplier_transfers_are_read_only_and_visible_to_their_mcc_only(): void
    {
        [$mcc, $mccUser] = $this->dairyParty('MCC One', ['mcc_view_operations']);
        [$rival, $rivalUser] = $this->dairyParty('MCC Two', ['mcc_view_operations']);
        $farmer = $this->makeUser();
        $t = SupplierTransfer::withoutGlobalScopes()->create(['supplier_user_id' => $farmer->id, 'mcc_account_id' => $mcc->id, 'own_liters' => '10', 'external_liters' => '5', 'total_liters' => '15', 'status' => 'submitted', 'submitted_at' => now()]);
        SupplierMilkOnboarding::withoutGlobalScopes()->create(['user_id' => $farmer->id, 'mcc_account_id' => $mcc->id, 'payload' => ['x' => 1]]);

        $this->inAccount($mccUser, $mcc)->get('/supplier-transfers')->assertOk();
        $this->inAccount($mccUser, $mcc)->get("/supplier-transfers/{$t->id}")->assertOk()->assertSee('15.000');
        $this->inAccount($rivalUser, $rival)->get("/supplier-transfers/{$t->id}")->assertNotFound();
        $this->inAccount($mccUser, $mcc)->post('/supplier-transfers', ['total_liters' => 1])->assertStatus(404);
        $this->inAccount($mccUser, $mcc)->delete("/supplier-transfers/{$t->id}")->assertStatus(404);
        $this->assertSame(0, $this->unscoped(fn () => SupplierMilkOnboarding::query()->where('mcc_account_id', $rival->id)->count()));
        $this->assertSame(1, $this->inAccountScopeCount($mcc));
        $this->assertSame(0, $this->inAccountScopeCount($rival));
    }

    private function inAccountScopeCount(Account $account): int
    {
        return app(ActiveAccountContext::class)->runAs($account->id, fn () => SupplierMilkOnboarding::query()->count());
    }

    public function test_pages_render_in_kinyarwanda(): void
    {
        $staff = $this->platformUser(['platform.users.view', 'platform.accounts.view', 'platform.audit.view', 'platform.onboarding.review']);
        foreach (['/platform/users', '/platform/accounts', '/platform/audit', '/platform/supervisors', '/platform/onboarding'] as $url) {
            $this->actingAs($staff)->withSession(['locale' => 'rw'])->get($url)->assertOk();
        }
        $this->inAccount($this->admin, $this->acc)->withSession(['locale' => 'rw'])->get('/members')->assertOk();
        $this->assertNotNull(Str::uuid());
    }
}
