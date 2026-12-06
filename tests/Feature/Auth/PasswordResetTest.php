<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordResetMail;
use App\Models\AuditLog;
use App\Models\PasswordReset;
use App\Services\Auth\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\BuildsGemuraData;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use BuildsGemuraData;
    use RefreshDatabase;

    private function requestToken(string $email): string
    {
        $url = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$url) {
            $url = $mail->url;

            return true;
        });

        return basename(parse_url($url, PHP_URL_PATH));
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
    }

    public function test_link_is_mailed_and_only_a_digest_of_the_token_is_stored(): void
    {
        Mail::fake();
        $user = $this->makeUser(['email' => 'reset@example.test']);

        $this->post('/forgot-password', ['email' => 'reset@example.test'])->assertSessionHas('status');

        Mail::assertSent(PasswordResetMail::class, fn ($m) => $m->hasTo('reset@example.test'));
        $token = $this->requestToken('reset@example.test');
        $stored = PasswordReset::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertNotSame($token, $stored->token);
        $this->assertSame(hash('sha256', $token), $stored->token);
        $this->assertTrue($stored->expires_at->isFuture());
        $this->assertNull($stored->used_at);
    }

    public function test_response_is_identical_for_unknown_addresses_and_nothing_is_sent(): void
    {
        Mail::fake();
        $this->makeUser(['email' => 'known@example.test']);

        $this->post('/forgot-password', ['email' => 'known@example.test']);
        $known = session('status');
        $this->post('/forgot-password', ['email' => 'nobody@example.test']);
        $unknown = session('status');
        $this->assertNotNull($known);

        $this->assertSame($known, $unknown);
        Mail::assertSentCount(1);
    }

    public function test_inactive_users_do_not_receive_reset_links(): void
    {
        Mail::fake();
        $user = $this->makeUser(['email' => 'off@example.test']);
        DB::table('users')->where('id', $user->id)->update(['status' => 'inactive']);

        $this->post('/forgot-password', ['email' => 'off@example.test']);

        Mail::assertNothingSent();
    }

    public function test_links_are_rate_limited_per_account(): void
    {
        Mail::fake();
        $this->makeUser(['email' => 'twice@example.test']);

        $this->post('/forgot-password', ['email' => 'twice@example.test']);
        $this->post('/forgot-password', ['email' => 'twice@example.test']);

        Mail::assertSentCount(1);
    }

    public function test_password_can_be_reset_once_and_old_password_stops_working(): void
    {
        Mail::fake();
        $user = $this->makeUser(['email' => 'flow@example.test', 'password_hash' => $this->legacyBcrypt('OldPass123')]);
        $this->post('/forgot-password', ['email' => 'flow@example.test']);
        $token = $this->requestToken('flow@example.test');

        $this->get("/reset-password/{$token}")->assertOk()->assertSee('Save password');

        $this->post('/reset-password', ['token' => $token, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
            ->assertRedirect('/login')->assertSessionHas('status');

        $this->assertStringStartsWith('$2y$', DB::table('users')->where('id', $user->id)->value('password_hash'));
        $this->post('/login', ['login' => $user->phone, 'password' => 'OldPass123'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $user->phone, 'password' => 'NewPass123'])->assertRedirect('/');
        $this->post('/logout');

        // Token cannot be reused.
        $this->post('/reset-password', ['token' => $token, 'password' => 'Another123', 'password_confirmation' => 'Another123'])->assertSessionHasErrors('password');
        $this->get("/reset-password/{$token}")->assertSee('invalid or has expired');
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset_completed')->count());
    }

    public function test_expired_tokens_are_rejected(): void
    {
        Mail::fake();
        $user = $this->makeUser(['email' => 'late@example.test']);
        $this->post('/forgot-password', ['email' => 'late@example.test']);
        $token = $this->requestToken('late@example.test');
        PasswordReset::query()->where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->post('/reset-password', ['token' => $token, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHasErrors('password');
        $this->assertFalse(app(PasswordResetService::class)->isValidToken($token));
    }

    public function test_unknown_tokens_and_weak_passwords_are_rejected(): void
    {
        $this->post('/reset-password', ['token' => str_repeat('a', 64), 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => str_repeat('a', 64), 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => str_repeat('a', 64), 'password' => 'NoDigitsHere', 'password_confirmation' => 'NoDigitsHere'])->assertSessionHasErrors('password');
    }

    public function test_other_outstanding_tokens_are_burned_after_a_successful_reset(): void
    {
        $user = $this->makeUser();
        $service = app(PasswordResetService::class);
        foreach (['t1', 't2'] as $plain) {
            (new PasswordReset)->forceFill(['user_id' => $user->id, 'token' => PasswordResetService::digest($plain), 'expires_at' => now()->addHour()])->save();
        }

        $this->assertNotNull($service->reset('t1', 'NewPass123'));
        $this->assertNull($service->reset('t2', 'Other12345'));
        $this->assertSame(0, PasswordReset::query()->whereNull('used_at')->count());
    }
}
