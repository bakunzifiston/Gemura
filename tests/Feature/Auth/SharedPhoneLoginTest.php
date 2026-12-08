<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\BuildsGemuraData;
use Tests\TestCase;

/**
 * Recovered data stores the same number in different formats on different people (0788…, 788…, 250788…). Signing in must never
 * guess which person is meant: the password decides, and anything ambiguous is refused.
 */
class SharedPhoneLoginTest extends TestCase
{
    use BuildsGemuraData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
    }

    public function test_each_person_signs_in_as_themselves_whichever_format_they_type(): void
    {
        $a = $this->makeUser(['phone' => '0788123456'], 'PassAlpha1');
        $b = $this->makeUser(['phone' => '250788123456'], 'PassBravo2');

        foreach (['0788123456', '250788123456', '788123456'] as $typed) {
            $this->post('/login', ['login' => $typed, 'password' => 'PassAlpha1'])->assertRedirect('/');
            $this->assertAuthenticatedAs($a);
            $this->post('/logout');

            $this->post('/login', ['login' => $typed, 'password' => 'PassBravo2'])->assertRedirect('/');
            $this->assertAuthenticatedAs($b);
            $this->post('/logout');
        }
    }

    public function test_a_wrong_password_signs_nobody_in(): void
    {
        $this->makeUser(['phone' => '0788123456'], 'PassAlpha1');
        $this->makeUser(['phone' => '250788123456'], 'PassBravo2');

        $this->post('/login', ['login' => '0788123456', 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_when_two_people_have_the_same_number_and_password_nobody_is_guessed(): void
    {
        Log::spy();
        $this->makeUser(['phone' => '0788123456'], 'SamePass1');
        $this->makeUser(['phone' => '250788123456'], 'SamePass1');

        $this->post('/login', ['login' => '0788123456', 'password' => 'SamePass1'])->assertSessionHasErrors('login');
        $this->assertGuest();
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => $message === 'ambiguous phone sign-in refused' && count($context['candidates']) === 2 && $context['passwords_matching'] === 2)->once();
    }

    public function test_a_number_used_by_one_person_still_works_as_before_and_inactive_users_do_not_count(): void
    {
        $this->makeUser(['phone' => '250788123456'], 'OnlyOne1');
        $this->makeUser(['phone' => '0788123456', 'status' => 'inactive'], 'Other123');

        $this->post('/login', ['login' => '0788123456', 'password' => 'OnlyOne1'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}
