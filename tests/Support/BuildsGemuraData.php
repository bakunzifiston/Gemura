<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sanitized, synthetic fixtures. No production data is ever used in tests.
 */
trait BuildsGemuraData
{
    protected function makeAccount(array $overrides = []): Account
    {
        return Account::create(array_merge([
            'name' => 'Test Account '.Str::random(6),
            'code' => 'T'.strtoupper(Str::random(8)),
        ], $overrides));
    }

    protected function makeUser(array $overrides = [], string $password = 'Secret123'): User
    {
        $user = new User(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'name' => 'Test User',
            'phone' => '2507'.random_int(10000000, 99999999),
            'email' => Str::lower(Str::random(8)).'@example.test',
        ], $overrides));

        $user->password_hash = $overrides['password_hash'] ?? Hash::make($password);
        $user->save();

        return $user->refresh();
    }

    /**
     * A bcrypt hash with the "$2b$" prefix used by the legacy system (same algorithm as "$2y$").
     */
    protected function legacyBcrypt(string $plain): string
    {
        return '$2b$'.substr(password_hash($plain, PASSWORD_BCRYPT, ['cost' => 10]), 4);
    }
}
