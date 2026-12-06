<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class WalletPolicy extends AccountResourcePolicy
{
    protected string $module = 'wallets';

    /** Changing a balance is a sensitive action with its own permission. */
    public function adjust(User $user, Model $wallet): bool
    {
        return $this->hasAny($user, ['wallets.adjust']) && $this->sameAccount($user, $wallet);
    }
}
