<?php

namespace App\Authorization;

use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The single source of truth for "may this user do X?".
 *
 * An *assignment* is valid only if ALL of these hold (otherwise it grants nothing):
 *   users.status = active, accounts.status = active, account_memberships.status = active,
 *   user_accounts.status = active, platform_roles.is_active = true and
 *   user_accounts.platform_role_id is set.
 *
 * Results are memoised for the lifetime of this (request-scoped) instance only.
 * user_accounts.permissions (legacy jsonb) is deliberately NOT consulted (U4).
 */
class PermissionService
{
    /** @var array<string, Collection<int, object>> */
    private array $assignments = [];

    /** @var array<string, list<string>> */
    private array $roleCodes = [];

    public function __construct(private readonly PermissionCatalog $catalog) {}

    /**
     * Drops memoised results. Called at the start of every request so a revoked
     * membership or role is never honoured from a previous request's cache.
     */
    public function forget(): void
    {
        $this->assignments = [];
        $this->roleCodes = [];
    }

    public function catalog(): PermissionCatalog
    {
        return $this->catalog;
    }

    /**
     * Valid (user, account, role) assignments of the user, keyed by account id.
     *
     * @return Collection<string, object{user_account_id:string, account_id:string, account_type:string, role_id:string, role_slug:string, role_is_system:bool, role_is_assignable:bool}>
     */
    public function assignments(User $user): Collection
    {
        if (! $user->isActive()) {
            return collect();
        }

        return $this->assignments[$user->getKey()] ??= DB::table('user_accounts as ua')
            ->join('account_memberships as am', function ($join) {
                $join->on('am.user_id', '=', 'ua.user_id')->on('am.account_id', '=', 'ua.account_id');
            })
            ->join('accounts as a', 'a.id', '=', 'ua.account_id')
            ->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.user_id', $user->getKey())
            ->where('ua.status', 'active')
            ->where('am.status', 'active')
            ->where('a.status', 'active')
            ->where('r.is_active', true)
            ->select([
                'ua.id as user_account_id', 'ua.account_id', 'a.type as account_type',
                'r.id as role_id', 'r.slug as role_slug', 'r.is_system as role_is_system', 'r.is_assignable as role_is_assignable',
            ])
            ->get()
            ->keyBy('account_id');
    }

    /**
     * Layer B: the valid assignment of the user in this account, or null.
     */
    public function membership(User $user, string $accountId): ?object
    {
        return $this->assignments($user)->get($accountId);
    }

    /**
     * @return Collection<int, Account>
     */
    public function accessibleAccounts(User $user): Collection
    {
        $ids = $this->assignments($user)->keys()->all();

        return $ids === [] ? collect() : Account::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Layer C: effective account-scope permissions of the user in the account.
     *
     * @return list<string>
     */
    public function accountPermissions(User $user, string $accountId): array
    {
        $assignment = $this->membership($user, $accountId);

        return $assignment === null ? [] : $this->catalog->accountScope($this->codesOfRole($assignment->role_id));
    }

    public function can(User $user, string $code, string $accountId): bool
    {
        return in_array($this->catalog->canonical($code), $this->accountPermissions($user, $accountId), true);
    }

    /**
     * Layer A: platform-scope permissions. Only roles held in an ACTIVE account of
     * type "admin" count; the same role in a tenant account confers no platform power.
     *
     * @return list<string>
     */
    public function platformPermissions(User $user): array
    {
        $codes = [];

        foreach ($this->assignments($user) as $assignment) {
            if ($assignment->account_type === 'admin') {
                array_push($codes, ...$this->codesOfRole($assignment->role_id));
            }
        }

        return $this->catalog->platformScope($codes);
    }

    public function platformCan(User $user, string $code): bool
    {
        return in_array($code, $this->platformPermissions($user), true);
    }

    /**
     * Permission codes attached to a role (raw, unexpanded).
     *
     * @return list<string>
     */
    public function codesOfRole(string $roleId): array
    {
        return $this->roleCodes[$roleId] ??= DB::table('platform_role_permissions as rp')
            ->join('platform_permissions as p', 'p.id', '=', 'rp.platform_permission_id')
            ->where('rp.platform_role_id', $roleId)
            ->pluck('p.code')
            ->all();
    }

    /**
     * Account-scope permissions a role would confer.
     *
     * @return list<string>
     */
    public function accountPermissionsOfRole(string $roleId): array
    {
        return $this->catalog->accountScope($this->codesOfRole($roleId));
    }
}
