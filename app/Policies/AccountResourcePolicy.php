<?php

namespace App\Policies;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy for account-owned resources. An ability is granted only if
 *   (1) the user's role in the ACTIVE account holds "<module>.<action>"
 *       (or, in read-only support mode, the user holds platform.account_data.view), and
 *   (2) the resource belongs to the active account.
 * There is no super-user bypass.
 */
abstract class AccountResourcePolicy
{
    /** Permission module, e.g. "farms". */
    protected string $module;

    public function __construct(
        protected readonly PermissionService $permissions,
        protected readonly ActiveAccountContext $context,
        protected readonly AuditLogger $audit,
    ) {}

    public function viewAny(User $user): Response|bool
    {
        return $this->allowed($user, 'view');
    }

    public function view(User $user, Model $resource): Response|bool
    {
        return $this->allowed($user, 'view') && $this->sameAccount($user, $resource);
    }

    public function create(User $user): Response|bool
    {
        return $this->allowed($user, 'create');
    }

    public function update(User $user, Model $resource): Response|bool
    {
        return $this->allowed($user, 'edit') && $this->sameAccount($user, $resource);
    }

    public function delete(User $user, Model $resource): Response|bool
    {
        return $this->allowed($user, 'delete') && $this->sameAccount($user, $resource);
    }

    /**
     * Permission codes of which ANY grants the action. Override to map legacy codes.
     *
     * @return list<string>
     */
    protected function permissionsFor(string $action): array
    {
        return ["{$this->module}.{$action}"];
    }

    protected function allowed(User $user, string $action): bool
    {
        $accountId = $this->context->accountId();

        if ($accountId === null) {
            return false;
        }

        if ($this->context->isSupport()) {
            return $action === 'view' && $this->permissions->platformCan($user, 'platform.account_data.view');
        }

        foreach ($this->permissionsFor($action) as $code) {
            if ($this->permissions->can($user, $code, $accountId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Relations the per-row checks read, so a list can eager-load them (no query per row).
     *
     * @return list<string>
     */
    public function eagerRelations(): array
    {
        return [];
    }

    /** Does the active account have a stake in this record? (owner, or any party for shared records) */
    protected function visibleToActive(Model $resource): bool
    {
        $active = $this->context->accountId();

        if (method_exists($resource, 'accountColumns')) {
            return in_array($active, array_map(fn ($c) => $resource->getAttribute($c), $resource::accountColumns()), true);
        }

        return $this->resourceAccountId($resource) === $active;
    }

    /** True when the user holds any of the codes in the active account. */
    public function hasAny(User $user, array $codes): bool
    {
        $accountId = $this->context->accountId();

        if ($accountId === null || $this->context->isSupport()) {
            return false;
        }

        foreach ($codes as $code) {
            if ($this->permissions->can($user, $code, $accountId)) {
                return true;
            }
        }

        return false;
    }

    protected function sameAccount(User $user, Model $resource): bool
    {
        $same = $this->visibleToActive($resource);

        if (! $same) {
            $this->audit->record('cross_account_denied', $resource->getTable(), (string) $resource->getKey(), $user, [
                'active_account_id' => $this->context->accountId(),
            ]);
        }

        return $same;
    }

    protected function resourceAccountId(Model $resource): ?string
    {
        return $resource->getAttribute('account_id');
    }
}
