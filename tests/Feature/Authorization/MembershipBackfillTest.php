<?php

namespace Tests\Feature\Authorization;

use App\Models\AuditLog;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class MembershipBackfillTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    /** user_accounts row WITHOUT a membership. */
    private function assignment($user, $account, $role, string $status = 'active', ?string $roleText = null): UserAccount
    {
        $row = (new UserAccount)->forceFill([
            'user_id' => $user->id, 'account_id' => $account->id, 'platform_role_id' => $role?->id,
            'role' => $roleText ?? $role?->slug ?? 'supplier', 'status' => $status,
        ]);
        $row->save();

        return $row;
    }

    /** @return array<string, UserAccount> */
    private function scenario(): array
    {
        $role = $this->makeRole('collector', ['farms.view']);
        $rows = [];
        $mk = fn () => [$this->makeUser(), $this->makeAccount()];

        [$u, $a] = $mk();
        $rows['valid'] = $this->assignment($u, $a, $role);

        [$u, $a] = $mk();
        $rows['assignment_inactive'] = $this->assignment($u, $a, $role, 'inactive');

        [$u, $a] = $mk();
        DB::table('users')->where('id', $u->id)->update(['status' => 'inactive']);
        $rows['user_inactive'] = $this->assignment($u, $a, $role);

        [$u, $a] = $mk();
        DB::table('accounts')->where('id', $a->id)->update(['status' => 'inactive']);
        $rows['account_inactive'] = $this->assignment($u, $a, $role);

        [$u, $a] = $mk();
        $rows['no_role'] = $this->assignment($u, $a, null);

        [$u, $a] = $mk();
        $rows['role_inactive'] = $this->assignment($u, $a, $this->makeRole('off', [], ['is_active' => false]));

        [$u, $a] = $mk();
        $rows['mismatch'] = $this->assignment($u, $a, $role, 'active', 'manager');

        [$u, $a] = $mk();
        $rows['has_inactive_membership'] = $this->assignment($u, $a, $role);
        DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $a->id, 'user_id' => $u->id, 'status' => 'inactive', 'updated_at' => now()]);

        [$u, $a] = $mk();
        $rows['has_active_membership'] = $this->assignment($u, $a, $role);
        DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $a->id, 'user_id' => $u->id, 'status' => 'active', 'updated_at' => now()]);

        return $rows;
    }

    private function membershipCount(): int
    {
        return DB::table('account_memberships')->count();
    }

    public function test_dry_run_is_the_default_and_writes_nothing(): void
    {
        $this->scenario();
        $before = $this->membershipCount();

        $this->artisan('gemura:memberships:backfill')->expectsOutputToContain('DRY RUN')->assertSuccessful();

        $this->assertSame($before, $this->membershipCount());
        $this->assertSame(0, AuditLog::query()->where('action', 'memberships_backfilled')->count());
    }

    public function test_only_valid_active_assignments_get_a_membership(): void
    {
        $rows = $this->scenario();
        $before = $this->membershipCount();

        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();

        $this->assertSame($before + 1, $this->membershipCount());
        $created = DB::table('account_memberships')->where('user_id', $rows['valid']->user_id)->where('account_id', $rows['valid']->account_id)->sole();
        $this->assertSame('active', $created->status);

        foreach (['assignment_inactive', 'user_inactive', 'account_inactive', 'no_role', 'role_inactive', 'mismatch'] as $key) {
            $this->assertSame(0, DB::table('account_memberships')->where('user_id', $rows[$key]->user_id)->where('account_id', $rows[$key]->account_id)->count(), $key);
        }
    }

    public function test_existing_memberships_are_preserved_even_when_not_active(): void
    {
        $rows = $this->scenario();

        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();

        $inactive = DB::table('account_memberships')->where('user_id', $rows['has_inactive_membership']->user_id)->sole();
        $this->assertSame('inactive', $inactive->status, 'an inactive membership is a decision, never silently reactivated');
        $this->assertSame(1, DB::table('account_memberships')->where('user_id', $rows['has_active_membership']->user_id)->count());
    }

    public function test_it_is_idempotent_and_never_touches_user_accounts(): void
    {
        $this->scenario();
        $snapshot = DB::table('user_accounts')->orderBy('id')->get()->toJson();

        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();
        $afterFirst = $this->membershipCount();
        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();

        $this->assertSame($afterFirst, $this->membershipCount());
        $this->assertSame($snapshot, DB::table('user_accounts')->orderBy('id')->get()->toJson());
        $this->assertSame(['inserted' => 0], array_intersect_key(AuditLog::query()->where('action', 'memberships_backfilled')->orderByDesc('id')->first()->changes, ['inserted' => 0]));
    }

    public function test_report_lists_skipped_and_ambiguous_assignments_with_reasons_and_ids_only(): void
    {
        $rows = $this->scenario();
        $path = tempnam(sys_get_temp_dir(), 'bf');

        $this->artisan('gemura:memberships:backfill', ['--report' => $path])->assertSuccessful();
        $report = json_decode(file_get_contents($path), true);
        unlink($path);

        $reasons = collect($report['skipped'])->keyBy('user_account_id');
        $this->assertSame('role_text_mismatch', $reasons[$rows['mismatch']->id]['reason']);
        $this->assertSame('yes', $reasons[$rows['mismatch']->id]['ambiguous']);
        $this->assertSame('no_platform_role', $reasons[$rows['no_role']->id]['reason']);
        $this->assertSame('membership_exists_not_active', $reasons[$rows['has_inactive_membership']->id]['reason']);
        $this->assertSame('yes', $reasons[$rows['has_inactive_membership']->id]['ambiguous']);
        $this->assertSame('assignment_not_active', $reasons[$rows['assignment_inactive']->id]['reason']);
        $this->assertSame('membership_exists', $reasons[$rows['has_active_membership']->id]['reason']);
        $this->assertSame(1, $report['summary']['to_create']);
        $this->assertSame(3, $report['summary']['ambiguous']);

        foreach (['phone', 'email', 'password', 'name'] as $personal) {
            $this->assertStringNotContainsStringIgnoringCase('"'.$personal, json_encode($report));
        }
    }

    public function test_apply_is_audited_with_a_summary(): void
    {
        $this->scenario();
        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();

        $log = AuditLog::query()->where('action', 'memberships_backfilled')->sole();
        $this->assertSame(1, $log->changes['inserted']);
        $this->assertSame(1, $log->changes['to_create']);
    }

    public function test_backfilled_members_gain_access_only_through_their_valid_role(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);
        $user = $this->makeUser();
        $this->assignment($user, $account, $this->makeRole('viewer', ['farms.view']));

        $this->inAccount($user, $account)->getJson('/farms')->assertForbidden(); // no membership yet
        $this->artisan('gemura:memberships:backfill', ['--apply' => true])->assertSuccessful();
        $this->inAccount($user, $account)->getJson('/farms')->assertOk();
        $this->getJson('/animals')->assertForbidden();
    }
}
