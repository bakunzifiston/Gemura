<?php

namespace App\Policies;

use App\Authorization\PermissionService;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Global reference data (species, breeds): every ability needs the explicit platform permission.
 */
abstract class PlatformResourcePolicy
{
    protected string $permission = 'platform.reference_data.manage';

    public function __construct(protected readonly PermissionService $permissions) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->platformCan($user, $this->permission);
    }

    public function view(User $user, Model $resource): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $resource): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Model $resource): bool
    {
        return $this->viewAny($user);
    }
}
