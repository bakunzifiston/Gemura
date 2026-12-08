<?php

namespace Tests\Feature\Recovery;

use App\Services\Recovery\RecoveryReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class RecoveryReadinessTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private function checkStatus(string $check): string
    {
        return collect(app(RecoveryReadiness::class)->checks())->firstWhere('check', $check)['status'];
    }

    public function test_a_real_platform_administrator_is_required_and_the_demo_one_does_not_count(): void
    {
        $platform = $this->makeAccount(['type' => 'admin', 'name' => 'Platform']);
        $demo = $this->makeUser(['email' => 'admin@demo.test']);
        $this->enroll($demo, $platform, $this->makeRole('platform-admin', ['platform.users.view']));

        $this->assertSame('fail', $this->checkStatus('A real (non-demo) platform administrator exists'));

        $real = $this->makeUser(['email' => 'ceo@company.example']);
        $this->enroll($real, $platform, $this->makeRole('platform-admin2', ['platform.users.view']));

        $this->assertSame('pass', $this->checkStatus('A real (non-demo) platform administrator exists'));
    }

    public function test_demo_records_and_system_admin_in_tenant_accounts_are_blockers(): void
    {
        $this->assertSame('pass', $this->checkStatus('No demo accounts or users'));
        $this->makeAccount(['name' => 'Demo Dairy Farm', 'code' => 'DEMO-FARM']);
        $this->assertSame('fail', $this->checkStatus('No demo accounts or users'));

        $tenant = $this->makeAccount();
        $this->assertSame('pass', $this->checkStatus('No system_admin inside tenant accounts'));
        $role = $this->makeRole('x', [], ['slug' => 'system_admin']);
        $this->enroll($this->makeUser(), $tenant, $role);
        $this->assertSame('fail', $this->checkStatus('No system_admin inside tenant accounts'));
    }

    public function test_shared_numbers_and_role_less_memberships_are_listed_but_only_warn(): void
    {
        $this->makeUser(['phone' => '0788123456']);
        $this->makeUser(['phone' => '250788123456']);
        $this->makeUser(['phone' => '250788999999']);
        $account = $this->makeAccount();
        $person = $this->makeUser();
        DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $account->id, 'user_id' => $person->id, 'status' => 'active', 'updated_at' => now()]);

        $readiness = app(RecoveryReadiness::class);

        $this->assertCount(1, $readiness->phoneCollisions());
        $this->assertSame(2, $readiness->phoneCollisions()[0]->users);
        $this->assertSame([[$account->id, $person->id]], array_map(fn ($r) => [$r->account_id, $r->user_id], $readiness->rolelessMemberships()));
        $this->assertSame('warn', $this->checkStatus('Memberships without a role'));
    }

    public function test_the_checks_change_nothing(): void
    {
        $this->makeUser(['phone' => '0788123456']);
        $before = [DB::table('users')->count(), DB::table('user_accounts')->count(), DB::table('audit_logs')->count()];

        app(RecoveryReadiness::class)->checks();

        $this->assertSame($before, [DB::table('users')->count(), DB::table('user_accounts')->count(), DB::table('audit_logs')->count()]);
    }
}
