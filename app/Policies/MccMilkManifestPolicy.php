<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MccMilkManifestPolicy extends AccountResourcePolicy
{
    protected string $module = 'mcc';

    protected function permissionsFor(string $action): array
    {
        return match ($action) {
            'view' => ['view_collections', 'mcc_view_operations', 'mcc_view_own_operations'],
            'create' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            'edit' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            'delete' => ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations'],
            default => [],
        };
    }

    public function submit(User $user, Model $manifest): bool
    {
        return $this->hasAny($user, ['mcc_floor_operations', 'mcc_manage_operations', 'mcc_manage_own_operations']) && $this->sameAccount($user, $manifest);
    }

    /** Accept, reject or reopen: the MCC decides. */
    public function decide(User $user, Model $manifest): bool
    {
        return $this->hasAny($user, ['mcc_accept_manifests']) && $this->sameAccount($user, $manifest);
    }
}
