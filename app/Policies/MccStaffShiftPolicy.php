<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MccStaffShiftPolicy extends AccountResourcePolicy
{
    protected string $module = 'mcc';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations'],
            'create' => ['mcc_manage_operations', 'mcc_floor_operations'],
            'edit' => ['mcc_manage_operations', 'mcc_floor_operations'],
            'delete' => ['mcc_manage_operations'],
            default => [],
        };
    }

    public function end(User $user, Model $shift): bool
    {
        return $this->hasAny($user, ['mcc_manage_operations', 'mcc_floor_operations']) && $this->sameAccount($user, $shift);
    }
}
