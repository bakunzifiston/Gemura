<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\BuildsGemuraData;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use BuildsGemuraData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
    }

    public function test_login_page_renders_and_guests_are_redirected_to_it(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_user_can_sign_in_with_phone_in_any_common_format(): void
    {
        $this->makeUser(['phone' => '250788123456']);

        foreach (['250788123456', '0788123456', '+250 788 123 456', '788123456'] as $typed) {
            $this->post('/login', ['login' => $typed, 'password' => 'Secret123'])->assertRedirect('/');
            $this->assertAuthenticated();
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_user_can_sign_in_with_email_case_insensitively(): void
    {
        $this->makeUser(['email' => 'Farmer@Example.test']);

        $this->post('/login', ['login' => 'farmer@example.TEST', 'password' => 'Secret123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_ambiguous_email_cannot_be_used_to_sign_in(): void
    {
        $this->makeUser(['email' => 'shared@example.test']);
        $this->makeUser(['email' => 'shared@example.test']);

        $this->post('/login', ['login' => 'shared@example.test', 'password' => 'Secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_wrong_password_and_unknown_user_get_the_same_error(): void
    {
        $user = $this->makeUser();

        $this->from('/login')->post('/login', ['login' => $user->phone, 'password' => 'wrong'])->assertRedirect('/login')->assertSessionHasErrors(['login' => __('auth.failed')]);
        $this->from('/login')->post('/login', ['login' => '250799999999', 'password' => 'wrong'])->assertSessionHasErrors(['login' => __('auth.failed')]);
        $this->assertGuest();
    }

    public function test_inactive_users_cannot_sign_in(): void
    {
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['status' => 'inactive']);

        $this->post('/login', ['login' => $user->phone, 'password' => 'Secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_legacy_2b_bcrypt_hashes_work_and_are_never_rewritten(): void
    {
        $hash = $this->legacyBcrypt('Legacy#Pass1');
        $this->assertStringStartsWith('$2b$10$', $hash);
        $user = $this->makeUser(['password_hash' => $hash]);

        $this->post('/login', ['login' => $user->phone, 'password' => 'Legacy#Pass1'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($hash, DB::table('users')->where('id', $user->id)->value('password_hash'));
    }

    public function test_2y_hashes_also_work(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['login' => $user->phone, 'password' => 'Secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_records_history_audit_and_does_not_touch_updated_at(): void
    {
        $user = $this->makeUser();
        $before = DB::table('users')->where('id', $user->id)->value('updated_at');

        $this->withHeader('User-Agent', 'PHPUnit-Agent')->post('/login', ['login' => $user->phone, 'password' => 'Secret123']);

        $row = DB::table('users')->where('id', $user->id)->first();
        $this->assertNotNull($row->last_login);
        $this->assertSame('127.0.0.1', $row->last_login_ip);
        $this->assertSame('PHPUnit-Agent', $row->last_login_device);
        $this->assertSame($before, $row->updated_at);

        $log = AuditLog::query()->where('action', 'login')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
    }

    public function test_failed_login_is_audited_without_storing_the_typed_identifier_or_password(): void
    {
        $user = $this->makeUser();
        $this->post('/login', ['login' => $user->phone, 'password' => 'wrong-password-123']);

        $log = AuditLog::query()->where('action', 'login_failed')->firstOrFail();
        $dump = json_encode($log->toArray());
        $this->assertStringNotContainsString($user->phone, $dump);
        $this->assertStringNotContainsString('wrong-password-123', $dump);
        $this->assertArrayHasKey('identifier_digest', $log->changes);
    }

    public function test_session_id_is_regenerated_on_login_and_logout_invalidates_the_session(): void
    {
        $user = $this->makeUser();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['login' => $user->phone, 'password' => 'Secret123']);
        $this->assertNotSame($before, session()->getId());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame(1, AuditLog::query()->where('action', 'logout')->count());
        $this->get('/')->assertRedirect('/login');
    }

    public function test_responses_never_contain_the_password_hash_or_legacy_token(): void
    {
        $user = $this->makeUser(['token' => 'legacy-token-value']);
        $hash = DB::table('users')->where('id', $user->id)->value('password_hash');

        $body = $this->post('/login', ['login' => $user->phone, 'password' => 'Secret123'], ['Accept' => 'text/html'])
            ->assertRedirect('/')->getContent();
        $page = $this->get('/')->assertOk()->getContent();

        foreach ([$body, $page] as $content) {
            $this->assertStringNotContainsString($hash, $content);
            $this->assertStringNotContainsString('legacy-token-value', $content);
        }
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => $user->phone, 'password' => 'bad']);
        }

        // Even the right password is refused while locked out.
        $this->post('/login', ['login' => $user->phone, 'password' => 'Secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_away_from_the_login_page(): void
    {
        $this->actingAs($this->makeUser())->get('/login')->assertRedirect('/');
    }

    public function test_remember_me_is_not_available_because_users_has_no_remember_token(): void
    {
        $this->assertSame('', $this->makeUser()->getRememberTokenName());
    }

    public function test_interface_can_be_switched_to_kinyarwanda(): void
    {
        $this->get('/locale/rw')->assertRedirect();
        $this->get('/login')->assertSee('Injira')->assertDontSee('Sign in');
        $this->get('/locale/xx')->assertNotFound();
    }
}
