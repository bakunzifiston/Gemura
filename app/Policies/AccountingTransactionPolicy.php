<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AccountingTransactionPolicy extends AccountResourcePolicy
{
    protected string $module = 'accounting';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['accounting.view'],
            'create' => ['accounting.create'],
            default => [],
        };
    }

    public function reverse(User $user, Model $transaction): bool
    {
        return $this->hasAny($user, ['accounting.reverse']) && $this->sameAccount($user, $transaction);
    }
}
