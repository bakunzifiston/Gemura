<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MccGateDeliveryPolicy extends AccountResourcePolicy
{
    protected string $module = 'collections';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_collections', 'mcc_view_operations', 'mcc_view_own_operations'],
            'create' => ['create_collections', 'mcc_floor_operations', 'mcc_manage_operations'],
            'edit' => ['update_collections', 'mcc_manage_operations'],
            'delete' => [],
            default => [],
        };
    }

    /** Crediting a delivery to its farmers. */
    public function credit(User $user, Model $delivery): bool
    {
        return $this->hasAny($user, ['mcc_manage_operations', 'update_collections']) && $this->sameAccount($user, $delivery);
    }
}
