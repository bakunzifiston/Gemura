<?php

namespace Tests\Feature\Account;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

/**
 * "My profile": a person changes their own details and password; sign-in identifiers and the password need the current password.
 */
class ProfileTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
    }

    private function person(array $o = [])
    {
        $account = $this->makeAccount(['name' => 'Kirehe MCC']);
        $user = $this->makeUser(array_merge(['first_name' => 'Jean', 'last_name' => 'Habimana', 'name' => 'Jean Habimana', 'phone' => '250788111222', 'email' => 'jean@example.test'], $o), 'OldPass123');
        $this->enroll($user, $account, $this->makeRole('manager', ['view_sales']));

        return [$user, $account];
    }

    public function test_guests_are_sent_to_login_and_a_member_sees_their_own_details_and_role(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        [$user, $account] = $this->person();

        $this->inAccount($user, $account)->get('/profile')->assertOk()->assertSee('Jean')->assertSee('250788111222')->assertSee('Kirehe MCC')->assertSee('Manager');
        $this->inAccount($user, $account)->get('/')->assertOk()->assertSee(route('profile.edit'), false);
    }

    public function test_a_person_without_an_active_account_can_still_open_the_profile(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_names_and_address_change_without_the_password_and_are_audited_without_values(): void
    {
        [$user, $account] = $this->person();

        $this->inAccount($user, $account)->put('/profile', ['first_name' => 'Jeanne', 'last_name' => 'Habimana', 'email' => 'jean@example.test', 'phone' => '250788111222', 'address' => 'Kirehe'])->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertSame(['Jeanne Habimana', 'Kirehe'], [$fresh->name, $fresh->address]);
        $log = $this->unscoped(fn () => AuditLog::query()->where('action', 'profile.updated')->firstOrFail());
        $this->assertEqualsCanonicalizing(['first_name', 'address'], $log->changes['fields']);
        $this->assertStringNotContainsString('Jeanne', json_encode($log->changes));
    }

    public function test_changing_the_phone_or_email_needs_the_current_password_and_a_free_identifier(): void
    {
        [$user, $account] = $this->person();
        $this->makeUser(['phone' => '250788333444', 'email' => 'taken@example.test']);
        $base = ['first_name' => 'Jean', 'last_name' => 'Habimana', 'email' => 'jean@example.test', 'phone' => '0788555666'];

        $this->inAccount($user, $account)->put('/profile', $base)->assertSessionHasErrors('current_password');
        $this->inAccount($user, $account)->put('/profile', $base + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('250788111222', $user->fresh()->phone);

        $this->inAccount($user, $account)->put('/profile', array_merge($base, ['phone' => '0788333444', 'current_password' => 'OldPass123']))->assertSessionHasErrors('phone');
        $this->inAccount($user, $account)->put('/profile', array_merge($base, ['email' => 'TAKEN@example.test', 'current_password' => 'OldPass123']))->assertSessionHasErrors('email');
        $this->inAccount($user, $account)->put('/profile', array_merge($base, ['phone' => '12345', 'current_password' => 'OldPass123']))->assertSessionHasErrors('phone');

        $this->inAccount($user, $account)->put('/profile', $base + ['current_password' => 'OldPass123'])->assertSessionHasNoErrors();
        $this->assertSame('250788555666', $user->fresh()->phone, 'stored in the canonical form');

        // the same number typed in another format is not a change
        $this->inAccount($user, $account)->put('/profile', array_merge($base, ['phone' => '788555666', 'first_name' => 'Jo']))->assertSessionHasNoErrors();
        $this->assertSame(['250788555666', 'Jo'], [$user->fresh()->phone, $user->fresh()->first_name]);
    }

    public function test_the_password_changes_only_with_the_current_one_a_strong_new_one_and_a_matching_repeat(): void
    {
        [$user, $account] = $this->person();
        $go = fn (array $d) => $this->inAccount($user, $account)->put('/profile/password', $d);

        $go(['current_password' => 'wrong', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456'])->assertSessionHasErrors('current_password');
        $go(['current_password' => 'OldPass123', 'password' => 'short1', 'password_confirmation' => 'short1'])->assertSessionHasErrors('password');
        $go(['current_password' => 'OldPass123', 'password' => 'onlyletters', 'password_confirmation' => 'onlyletters'])->assertSessionHasErrors('password');
        $go(['current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'different1'])->assertSessionHasErrors('password');
        $go(['current_password' => 'OldPass123', 'password' => 'OldPass123', 'password_confirmation' => 'OldPass123'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->getAuthPassword()));

        $go(['current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456'])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->getAuthPassword()));
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'password.changed')->count()));
        $this->assertStringNotContainsString('NewPass456', json_encode($this->unscoped(fn () => AuditLog::query()->get()->toArray())));
        $this->inAccount($user, $account)->get('/profile')->assertOk();
    }

    public function test_the_new_password_signs_in_and_the_old_one_does_not(): void
    {
        [$user, $account] = $this->person();
        $this->inAccount($user, $account)->put('/profile/password', ['current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456'])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/login', ['login' => '250788111222', 'password' => 'OldPass123'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '250788111222', 'password' => 'NewPass456'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_nobody_can_edit_somebody_else(): void
    {
        [$user, $account] = $this->person();
        [$victim] = $this->person(['phone' => '250788777888', 'email' => 'victim@example.test']);

        $this->inAccount($user, $account)->put('/profile', ['first_name' => 'Hacker', 'last_name' => 'X', 'phone' => '250788111222', 'email' => 'jean@example.test', 'id' => $victim->id, 'user_id' => $victim->id, 'password_hash' => 'x'])->assertSessionHasNoErrors();

        $this->assertSame('Jean', $victim->fresh()->first_name);
        $this->assertSame('Hacker', $user->fresh()->first_name);
        $this->assertNotSame('x', DB::table('users')->where('id', $user->id)->value('password_hash'));
    }
}
