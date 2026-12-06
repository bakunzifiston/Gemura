<?php

namespace App\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * User provider adapted to the Gemura `users` table:
 *
 *  - the credential lives in `password_hash` (legacy bcrypt, mostly "$2b$" prefixed);
 *  - users sign in with a phone number or an e-mail address (field "login");
 *  - only users whose status is "active" can authenticate;
 *  - stored hashes are never rewritten on login (the existing hashes are preserved).
 */
class GemuraUserProvider extends EloquentUserProvider implements UserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $login = trim((string) ($credentials['login'] ?? ''));

        if ($login === '') {
            return null;
        }

        $query = $this->newModelQuery()->where('status', UserStatus::Active->value);

        if (str_contains($login, '@')) {
            $users = $query->whereRaw('lower(email) = ?', [mb_strtolower($login)])->limit(2)->get();

            // E-mail is not unique in the schema; an ambiguous address cannot identify a person.
            return $users->count() === 1 ? $users->first() : null;
        }

        $candidates = self::phoneCandidates($login);

        if ($candidates === []) {
            return null;
        }

        return $query->whereIn('phone', $candidates)->first();
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $plain = (string) ($credentials['password'] ?? '');
        $stored = (string) $user->getAuthPassword();

        if ($plain === '' || $stored === '') {
            return false;
        }

        return $this->hasher->check($plain, self::normaliseBcrypt($stored));
    }

    /**
     * Existing hashes are kept exactly as they are.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        // Intentionally a no-op.
    }

    /**
     * "$2a$", "$2b$" and "$2x$" are the same bcrypt algorithm as "$2y$"; PHP's
     * password_verify() handles them, but Laravel's hasher only recognises "$2y$".
     */
    public static function normaliseBcrypt(string $hash): string
    {
        if (preg_match('/^\$2[abx]\$/', $hash) === 1) {
            return '$2y$'.substr($hash, 4);
        }

        return $hash;
    }

    /**
     * Digit-only phone forms that may represent the typed number
     * (e.g. 0788123456, 250788123456, +250 788 123 456, 788123456).
     *
     * @return list<string>
     */
    public static function phoneCandidates(string $input): array
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if ($digits === '' || strlen($digits) < 7) {
            return [];
        }

        $local = match (true) {
            str_starts_with($digits, '250') && strlen($digits) === 12 => substr($digits, 3),
            str_starts_with($digits, '0') && strlen($digits) === 10 => substr($digits, 1),
            strlen($digits) === 9 => $digits,
            default => null,
        };

        $forms = [$digits];

        if ($local !== null) {
            array_push($forms, $local, '0'.$local, '250'.$local, '+250'.$local);
        }

        return array_values(array_unique($forms));
    }
}
