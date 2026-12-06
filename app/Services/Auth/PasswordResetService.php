<?php

namespace App\Services\Auth;

use App\Enums\UserStatus;
use App\Mail\PasswordResetMail;
use App\Models\PasswordReset;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Password reset on top of the existing `password_resets` table
 * (user_id, token, expires_at, used_at). Only a SHA-256 digest of the
 * token is stored; the plain token exists only in the e-mailed link.
 */
class PasswordResetService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Sends reset links to the active account(s) registered with this e-mail.
     * Always silent about whether anything matched (no account enumeration).
     */
    public function sendLink(string $email): void
    {
        $users = User::query()
            ->where('status', UserStatus::Active->value)
            ->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])
            ->get();

        foreach ($users as $user) {
            $recent = PasswordReset::query()
                ->where('user_id', $user->getKey())
                ->where('created_at', '>', now()->subSeconds((int) config('auth.passwords.users.throttle', 60)))
                ->exists();

            if ($recent) {
                continue;
            }

            $plain = Str::random(64);

            // forceFill: the token digest is deliberately not mass-assignable.
            (new PasswordReset)->forceFill([
                'user_id' => $user->getKey(),
                'token' => self::digest($plain),
                'expires_at' => now()->addMinutes((int) config('auth.passwords.users.expire', 60)),
            ])->save();

            $this->audit->record('password_reset_requested', 'user', (string) $user->getKey(), $user);

            Mail::to($user->email)->send(new PasswordResetMail($user, route('password.reset', ['token' => $plain])));
        }
    }

    public function isValidToken(string $plain): bool
    {
        return $this->findUsable($plain, false) !== null;
    }

    /**
     * Sets a new password. Returns the user, or null if the token is unknown, used or expired.
     */
    public function reset(string $plain, string $newPassword): ?User
    {
        return DB::transaction(function () use ($plain, $newPassword) {
            $reset = $this->findUsable($plain, true);

            if ($reset === null) {
                return null;
            }

            $user = $reset->user;

            if (! $user instanceof User || ! $user->isActive()) {
                return null;
            }

            $user->forceFill(['password_hash' => Hash::make($newPassword)])->save();

            // Burn this token and every other outstanding one for the user.
            PasswordReset::query()
                ->where('user_id', $user->getKey())
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $this->audit->record('password_reset_completed', 'user', (string) $user->getKey(), $user);

            return $user;
        });
    }

    public static function digest(string $plain): string
    {
        return hash('sha256', $plain);
    }

    private function findUsable(string $plain, bool $lock): ?PasswordReset
    {
        $query = PasswordReset::query()
            ->with('user')
            ->where('token', self::digest($plain))
            ->whereNull('used_at')
            ->where('expires_at', '>', now());

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
