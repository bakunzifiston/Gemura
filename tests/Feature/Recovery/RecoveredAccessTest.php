<?php

namespace Tests\Feature\Recovery;

use App\Authorization\PermissionService;
use App\Models\Account;
use App\Models\AccountingTransaction;
use App\Models\ChartOfAccount;
use App\Models\PlatformRole;
use App\Models\User;
use App\Services\Recovery\RoleAssignmentPlanner;
use Database\Seeders\RolePermissionGrantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/**
 * The role clean-up of the recovered owners (system_admin -> least privilege) and what each resulting role can really do.
 */
class RecoveredAccessTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    /** @var array<string, PlatformRole> */
    private array $roles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/gemura-test-storage-'.bin2hex(random_bytes(4))); // files these tests write never touch the real storage folder

        foreach (['system_admin', 'admin', 'manager', 'supplier', 'customer', 'veterinary_officer', 'collector', 'agent', 'viewer'] as $slug) {
            $this->roles[$slug] = PlatformRole::query()->forceCreate(['slug' => $slug, 'name' => ucfirst($slug), 'is_active' => true, 'is_assignable' => $slug !== 'system_admin']);
        }

        $this->seed(RolePermissionGrantSeeder::class);
    }

    private function person(string $kind, string $role, ?Account $account = null): array
    {
        $account ??= $this->makeAccount(['type' => 'tenant']);
        $user = $this->makeUser(['account_type' => $kind]);
        $this->enroll($user, $account, $this->roles[$role]);

        return [$user, $account];
    }

    private function roleOf(User $user, Account $account): string
    {
        return (string) DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')->where('ua.user_id', $user->id)->where('ua.account_id', $account->id)->value('r.slug');
    }

    private function planner(): RoleAssignmentPlanner
    {
        return app(RoleAssignmentPlanner::class);
    }

    public function test_an_owner_without_activity_gets_the_role_of_their_kind_not_an_administrator_role(): void
    {
        [$farmer, $farm] = $this->person('supplier', 'system_admin');
        [$customer, $shop] = $this->person('customer', 'system_admin');
        [$vet, $clinic] = $this->person('veterinarian', 'system_admin');
        [$mcc, $centre] = $this->person('mcc', 'system_admin');

        $this->planner()->apply($this->planner()->plan());

        $this->assertSame(['supplier', 'customer', 'veterinary_officer', 'manager'], [$this->roleOf($farmer, $farm), $this->roleOf($customer, $shop), $this->roleOf($vet, $clinic), $this->roleOf($mcc, $centre)]);
        $this->assertSame(0, DB::table('user_accounts')->where('role', 'system_admin')->count());
        $this->assertSame(0, DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')->whereColumn('ua.role', '<>', 'r.slug')->count(), 'the role text follows the role');
    }

    public function test_what_a_person_did_in_the_account_decides_the_role(): void
    {
        [$bookkeeper, $coop] = $this->person('supplier', 'system_admin');
        $this->unscoped(fn () => AccountingTransaction::query()->create(['account_id' => $coop->id, 'transaction_date' => now(), 'total_amount' => '100.00', 'created_by' => $bookkeeper->id, 'ownership_basis' => 'sale_record']));

        [$collector, $mcc] = $this->person('mcc', 'system_admin');
        [$farmer] = $this->dairyParty('Farm', ['view_sales']);
        $this->saleBetween($farmer, $mcc, $collector);

        [$boss, $company] = $this->person('supplier', 'system_admin');
        $this->enroll($this->makeUser(), $company, $this->roles['viewer']);

        $this->planner()->apply($this->planner()->plan());

        $this->assertSame('admin', $this->roleOf($bookkeeper, $coop), 'recorded ledger entries');
        $this->assertSame('manager', $this->roleOf($collector, $mcc), 'recorded sales, no finance');
        $this->assertSame('admin', $this->roleOf($boss, $company), 'runs a team');
    }

    public function test_platform_administrators_are_never_touched_and_nothing_becomes_system_admin(): void
    {
        $platform = $this->makeAccount(['type' => 'admin', 'name' => 'Platform']);
        $admin = $this->makeUser();
        $this->enroll($admin, $platform, $this->roles['system_admin']);
        [, $farm] = $this->person('supplier', 'admin');

        $plan = $this->planner()->plan();

        $this->assertSame([], $plan['changes'], 'only system_admin assignments inside tenant accounts are reviewed');
        $this->planner()->apply($plan);
        $this->assertSame('system_admin', $this->roleOf($admin, $platform));
        $this->assertSame('admin', DB::table('platform_roles')->where('id', DB::table('user_accounts')->where('account_id', $farm->id)->value('platform_role_id'))->value('slug'), 'other roles are left as they are');
    }

    public function test_a_dry_run_changes_nothing_and_the_rollback_file_restores_every_role(): void
    {
        [$farmer, $farm] = $this->person('supplier', 'system_admin');
        $plan = $this->planner()->plan();
        $this->assertSame('system_admin', $this->roleOf($farmer, $farm));

        $applied = $this->planner()->apply($plan);
        $this->assertSame('supplier', $this->roleOf($farmer, $farm));
        $this->assertSame(0, $this->planner()->plan()['summary']['assignments'], 'repeating finds nothing left to change');

        $this->assertSame(1, $this->planner()->rollback($applied['file']));
        $this->assertSame('system_admin', $this->roleOf($farmer, $farm));
        @unlink($applied['file']);
    }

    public function test_the_resulting_roles_give_exactly_the_access_they_should(): void
    {
        [$farmer, $farm] = $this->person('supplier', 'supplier');
        [$bookkeeper, $coop] = $this->person('supplier', 'admin');
        [$owner, $legacy] = $this->person('supplier', 'system_admin');
        $permissions = app(PermissionService::class);

        $this->inAccount($farmer, $farm)->get('/payroll-runs')->assertForbidden();
        $this->inAccount($farmer, $farm)->get('/loans')->assertForbidden();
        $this->inAccount($farmer, $farm)->get('/wallets')->assertForbidden();
        $this->inAccount($farmer, $farm)->get('/ledger/trial-balance')->assertForbidden();

        $this->inAccount($bookkeeper, $coop)->get('/ledger/trial-balance')->assertOk();
        $this->assertFalse($permissions->can($bookkeeper, 'accounting.reverse', $coop->id), 'an admin cannot reverse postings');
        $this->assertFalse($permissions->can($bookkeeper, 'payroll.approve', $coop->id), 'an admin cannot approve payroll');
        $this->assertTrue($permissions->can($bookkeeper, 'accounting.manage', $coop->id));
        $this->assertTrue($permissions->can($owner, 'accounting.reverse', $legacy->id), 'what system_admin would have allowed, before the clean-up');
    }

    public function test_accounts_stay_isolated_after_the_clean_up(): void
    {
        [$ownerA, $a] = $this->person('mcc', 'system_admin');
        [$ownerB, $b] = $this->person('mcc', 'system_admin');
        [$farmer] = $this->dairyParty('Farm', ['view_sales']);
        $this->planner()->apply($this->planner()->plan());

        $sale = $this->saleBetween($farmer, $b, $ownerB);
        $chart = $this->unscoped(fn () => ChartOfAccount::query()->create(['code' => 'X-'.Str::random(4), 'name' => 'Cash', 'account_type' => 'Asset']));
        $tx = $this->unscoped(fn () => AccountingTransaction::query()->create(['account_id' => $b->id, 'transaction_date' => now(), 'total_amount' => '50.00', 'created_by' => $ownerB->id, 'ownership_basis' => 'sale_record']));

        $this->inAccount($ownerA, $a)->get("/milk-sales/{$sale->id}")->assertNotFound();
        $this->inAccount($ownerA, $a)->get("/accounting-transactions/{$tx->id}")->assertNotFound();
        $this->inAccount($ownerA, $b)->get("/milk-sales/{$sale->id}")->assertRedirect(); // an account the person does not belong to cannot be selected: they are sent back to choose one of their own
        $this->assertNotNull($chart);
    }
}
