<?php

namespace App\Policies;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * One shared chart. Platform staff with platform.chart_of_accounts.manage maintain it; accounts
 * with accounting.view may read it (read-only) in their active account.
 */
class ChartOfAccountPolicy
{
    public function __construct(private readonly PermissionService $permissions, private readonly ActiveAccountContext $context) {}

    public function viewAny(User $user): bool
    {
        if ($this->permissions->platformCan($user, 'platform.chart_of_accounts.manage')) {
            return true;
        }

        $account = $this->context->accountId();

        return $account !== null && ! $this->context->isSupport() && $this->permissions->can($user, 'accounting.view', $account);
    }

    public function view(User $user, Model $chart): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->permissions->platformCan($user, 'platform.chart_of_accounts.manage');
    }

    public function update(User $user, Model $chart): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Model $chart): bool
    {
        return $this->create($user);
    }
}
