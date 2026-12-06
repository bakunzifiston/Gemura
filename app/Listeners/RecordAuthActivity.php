<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Login history: updates users.last_login* and writes audit_logs rows.
 */
class RecordAuthActivity
{
    public function __construct(private readonly AuditLogger $audit, private readonly Request $request) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        // Query builder on purpose: a login must not bump users.updated_at.
        DB::table('users')->where('id', $user->getKey())->update([
            'last_login' => now(),
            'last_login_ip' => $this->request->ip(),
            'last_login_device' => mb_substr((string) $this->request->userAgent(), 0, 500) ?: null,
        ]);

        $this->audit->record('login', 'user', (string) $user->getKey(), $user);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->audit->record('logout', 'user', (string) $event->user->getKey(), $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $login = (string) ($event->credentials['login'] ?? '');

        $this->audit->record(
            'login_failed',
            'user',
            $user ? (string) $user->getKey() : 'unknown',
            $user,
            // Never store the typed identifier or password; a short digest is enough to correlate attempts.
            ['identifier_digest' => substr(hash('sha256', mb_strtolower($login)), 0, 16)],
        );
    }
}
