<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MccMilkTestResultPolicy extends ChildResourcePolicy
{
    protected string $module = 'collections';

    protected string $parent = 'mccGateDelivery';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_collections', 'mcc_view_operations', 'mcc_view_own_operations'],
            'create' => ['mcc_manage_operations', 'update_collections'],
            'edit' => ['mcc_manage_operations', 'update_collections'],
            'delete' => ['mcc_manage_operations', 'update_collections'],
            default => [],
        };
    }

    public function decide(User $user, Model $test): bool
    {
        return $this->hasAny($user, ['mcc_manage_operations', 'update_collections']) && $this->sameAccount($user, $test);
    }
}
