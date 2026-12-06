<?php

namespace App\Authorization;

use App\Http\Middleware\EnsureActiveAccount;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Chooses the active account at login: users.default_account_id if it is a valid
 * membership, otherwise the only valid account, otherwise none (user must choose).
 */
class DefaultAccountSelector
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function select(User $user, Session $session): ?string
    {
        $valid = $this->permissions->assignments($user)->keys();

        $choice = match (true) {
            $user->default_account_id !== null && $valid->contains($user->default_account_id) => $user->default_account_id,
            $valid->count() === 1 => $valid->first(),
            default => null,
        };

        $session->forget([EnsureActiveAccount::SESSION_KEY, EnsureActiveAccount::SUPPORT_KEY, EnsureActiveAccount::SUPPORT_EXPIRES_KEY]);

        if ($choice !== null) {
            $session->put(EnsureActiveAccount::SESSION_KEY, $choice);
        }

        return $choice;
    }
}
