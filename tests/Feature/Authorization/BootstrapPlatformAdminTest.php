<?php

namespace Tests\Feature\Authorization;

use App\Authorization\PermissionCatalog;
use App\Authorization\PermissionService;
use App\Authorization\PlatformBootstrapService;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class BootstrapPlatformAdminTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private const PASSWORD = 'Str0ng!Passphrase#1';

    /** The developer's real PLATFORM_ADMIN_* values in .env must never change what these tests prompt for. */
    protected function setUp(): void
    {
        parent::setUp();
        config(['platform_admin' => ['first_name' => null, 'last_name' => null, 'email' => null, 'phone' => null]]);
    }

    private function bootstrap(array $overrides = [])
    {
        $args = array_merge([
            '--first-name' => 'Ada', '--last-name' => 'Admin', '--email' => 'ada@example.test', '--force' => true,
        ], $overrides);

        return $this->artisan('gemura:platform:bootstrap-admin', $args)
            ->expectsQuestion('Phone number (optional)', '')
            ->expectsQuestion('Password (not echoed)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD);
    }

    public function test_the_administrator_details_can_come_from_the_environment_but_never_the_password(): void
    {
        config(['platform_admin' => ['first_name' => 'Env', 'last_name' => 'Admin', 'email' => 'env.admin@example.test', 'phone' => '0788123456']]);

        $this->artisan('gemura:platform:bootstrap-admin', ['--force' => true])
            ->expectsQuestion('Password (not echoed)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $user = User::query()->where('email', 'env.admin@example.test')->sole();
        $this->assertSame('Env Admin', $user->name);
        $this->assertSame('0788123456', $user->phone);
        $this->assertStringStartsWith('$2y$', $user->password_hash);
        $this->assertSame(1, AuditLog::query()->where('action', 'platform_bootstrapped')->count());
    }

    public function test_creates_admin_account_role_and_first_administrator_with_platform_permissions_only(): void
    {
        $this->bootstrap()->assertSuccessful();

        $account = DB::table('accounts')->where('type', 'admin')->sole();
        $this->assertSame('active', $account->status);

        $user = User::query()->where('email', 'ada@example.test')->sole();
        $this->assertTrue($user->isActive());
        $this->assertSame($account->id, $user->default_account_id);
        $this->assertStringStartsWith('$2y$', $user->password_hash);
        $this->assertNotSame(self::PASSWORD, $user->password_hash);

        $service = new PermissionService(app(PermissionCatalog::class));
        $this->assertEqualsCanonicalizing(app(PermissionCatalog::class)->platformCodes(), $service->platformPermissions($user));

        // Platform privileges are separated from tenant permissions: no account permissions at all.
        $this->assertSame([], $service->accountPermissions($user, $account->id));

        $role = DB::table('platform_roles')->where('slug', 'platform_admin')->sole();
        $this->assertTrue((bool) $role->is_system);
        $this->assertFalse((bool) $role->is_assignable, 'cannot be handed out through the account role endpoint');
        $this->assertSame(1, DB::table('user_accounts')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('account_memberships')->where('user_id', $user->id)->count());
    }

    public function test_the_new_administrator_can_sign_in_and_reach_platform_routes_but_not_tenant_data(): void
    {
        $tenant = $this->makeAccount();
        $this->seedLivestock($tenant);
        $this->bootstrap()->assertSuccessful();

        $this->post('/login', ['login' => 'ada@example.test', 'password' => self::PASSWORD])->assertRedirect('/');
        $this->getJson('/platform/accounts')->assertOk();
        $this->getJson('/farms')->assertForbidden();
    }

    public function test_it_can_only_run_once(): void
    {
        $this->bootstrap()->assertSuccessful();

        $this->artisan('gemura:platform:bootstrap-admin', ['--first-name' => 'Eve', '--last-name' => 'Two', '--email' => 'eve@example.test', '--force' => true])
            ->expectsOutputToContain('already been bootstrapped')
            ->assertFailed();

        $this->assertSame(1, DB::table('accounts')->where('type', 'admin')->count());
        $this->assertSame(0, User::query()->where('email', 'eve@example.test')->count());
        $this->expectException(\RuntimeException::class);
        app(PlatformBootstrapService::class)->bootstrap(['first_name' => 'E', 'last_name' => 'V', 'email' => 'eve@example.test'], self::PASSWORD);
    }

    public function test_weak_passwords_and_mismatches_are_rejected_and_nothing_is_created(): void
    {
        $this->artisan('gemura:platform:bootstrap-admin', ['--first-name' => 'A', '--last-name' => 'B', '--email' => 'a@example.test', '--force' => true])
            ->expectsQuestion('Phone number (optional)', '')
            ->expectsQuestion('Password (not echoed)', 'weakpass')
            ->expectsQuestion('Confirm password', 'weakpass')
            ->assertFailed();

        $this->artisan('gemura:platform:bootstrap-admin', ['--first-name' => 'A', '--last-name' => 'B', '--email' => 'a@example.test', '--force' => true])
            ->expectsQuestion('Phone number (optional)', '')
            ->expectsQuestion('Password (not echoed)', self::PASSWORD)
            ->expectsQuestion('Confirm password', 'different')
            ->expectsOutputToContain('do not match')
            ->assertFailed();

        $this->assertSame(0, DB::table('accounts')->where('type', 'admin')->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_an_existing_user_is_never_promoted(): void
    {
        $this->makeUser(['email' => 'ada@example.test']);

        $this->bootstrap()->expectsOutputToContain('refusing to promote')->assertFailed();

        $this->assertSame(0, DB::table('accounts')->where('type', 'admin')->count());
    }

    public function test_declining_the_confirmation_creates_nothing(): void
    {
        $this->artisan('gemura:platform:bootstrap-admin', ['--first-name' => 'A', '--last-name' => 'B', '--email' => 'a@example.test'])
            ->expectsQuestion('Phone number (optional)', '')
            ->expectsQuestion('Password (not echoed)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsConfirmation('Create the platform account and its first administrator?', 'no')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_audit_entry_contains_ids_only_and_no_secrets_or_personal_data(): void
    {
        $this->bootstrap()->assertSuccessful();

        $log = AuditLog::query()->where('action', 'platform_bootstrapped')->sole();
        $dump = json_encode($log->toArray());

        $this->assertStringNotContainsString(self::PASSWORD, $dump);
        $this->assertStringNotContainsString('ada@example.test', $dump);
        $this->assertStringNotContainsString('$2y$', $dump);
        $this->assertSame('platform_admin', $log->changes['role']);
    }

    public function test_there_is_no_http_route_that_can_bootstrap_or_register_anyone(): void
    {
        foreach (Route::getRoutes() as $route) {
            $this->assertDoesNotMatchRegularExpression('/bootstrap|register|signup|setup/i', $route->uri(), $route->uri());
        }
    }

    public function test_password_can_be_supplied_through_an_environment_variable_instead_of_the_prompt(): void
    {
        putenv('GEMURA_BOOTSTRAP_PW='.self::PASSWORD);

        $this->artisan('gemura:platform:bootstrap-admin', [
            '--first-name' => 'Ada', '--last-name' => 'Admin', '--email' => 'ada@example.test', '--force' => true, '--password-env' => 'GEMURA_BOOTSTRAP_PW',
        ])->expectsQuestion('Phone number (optional)', '')->assertSuccessful();

        putenv('GEMURA_BOOTSTRAP_PW');
        $this->assertSame(1, User::query()->count());
    }
}
