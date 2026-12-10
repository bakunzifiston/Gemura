<?php

namespace App\Services\Admin;

use App\Authorization\PermissionService;
use App\Enums\AccountMembershipStatus;
use App\Enums\AccountType;
use App\Enums\UserAccountStatus;
use App\Models\Account;
use App\Models\AccountMembership;
use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Platform-level management of user-account memberships. A membership is two rows (user_accounts holds the role,
 * account_memberships holds the status); both are always written together. Nothing is assigned automatically, a reason is
 * always required, and the platform account, your own membership and system roles are protected.
 */
class PlatformMembershipService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Adds an active user to an account with a role, or gives a role to an existing membership that has none.
     *
     * @throws ValidationException
     */
    public function add(User $actor, User $target, Account $account, PlatformRole $role, string $reason): UserAccount
    {
        $this->reason($reason);
        $this->guardAccount($account);
        $this->guardRole($role);

        if ($target->getKey() === $actor->getKey()) {
            $this->fail('membership', 'self_membership');
        }

        if (! $target->isActive()) {
            $this->fail('membership', 'user_inactive');
        }

        return DB::transaction(function () use ($actor, $target, $account, $role, $reason) {
            DB::table('accounts')->where('id', $account->getKey())->lockForUpdate()->first();

            $hasAssignment = UserAccount::query()->where('account_id', $account->getKey())->where('user_id', $target->getKey())->exists();
            $membership = AccountMembership::query()->where('account_id', $account->getKey())->where('user_id', $target->getKey())->first();

            if ($hasAssignment || ($membership !== null && $membership->status !== AccountMembershipStatus::Active)) {
                $this->fail('membership', 'already_member');
            }

            $link = (new UserAccount)->forceFill([
                'user_id' => $target->getKey(), 'account_id' => $account->getKey(), 'role' => $role->slug, 'platform_role_id' => $role->getKey(),
                'status' => UserAccountStatus::Active, 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $link->save();

            if ($membership === null) {
                (new AccountMembership)->forceFill([
                    'account_id' => $account->getKey(), 'user_id' => $target->getKey(), 'status' => AccountMembershipStatus::Active, 'member_since' => now(),
                    'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
                ])->save();
            }

            $this->audit->record($membership === null ? 'platform.membership_added' : 'platform.membership_role_completed', 'user_account', (string) $link->getKey(), $actor, [
                'account_id' => $account->getKey(), 'target_user_id' => $target->getKey(), 'role' => $role->slug, 'reason' => $this->trim($reason),
            ]);
            $this->permissions->forget();

            return $link;
        });
    }

    /**
     * Changes the role of an existing membership. Never your own.
     *
     * @throws ValidationException
     */
    public function changeRole(User $actor, UserAccount $link, PlatformRole $role, string $reason): void
    {
        $this->reason($reason);
        $this->guardLink($actor, $link);
        $this->guardRole($role);

        DB::transaction(function () use ($actor, $link, $role, $reason) {
            $before = $link->role;
            $link->forceFill(['platform_role_id' => $role->getKey(), 'role' => $role->slug, 'updated_by' => $actor->getKey()])->save();
            $this->audit->record('platform.membership_role_changed', 'user_account', (string) $link->getKey(), $actor, [
                'account_id' => $link->account_id, 'target_user_id' => $link->user_id, 'role_before' => $before, 'role_after' => $role->slug, 'reason' => $this->trim($reason),
            ]);
            $this->permissions->forget();
        });
    }

    /**
     * Deactivates or reactivates a membership (both rows). Never your own.
     *
     * @throws ValidationException
     */
    public function setActive(User $actor, UserAccount $link, bool $active, string $reason): void
    {
        $this->reason($reason);
        $this->guardLink($actor, $link);

        DB::transaction(function () use ($actor, $link, $active, $reason) {
            $link->forceFill(['status' => $active ? UserAccountStatus::Active : UserAccountStatus::Inactive, 'updated_by' => $actor->getKey()])->save();
            AccountMembership::query()->where('account_id', $link->account_id)->where('user_id', $link->user_id)
                ->update(['status' => $active ? 'active' : 'inactive', 'updated_by' => $actor->getKey(), 'updated_at' => now()]);
            $this->audit->record($active ? 'platform.membership_reactivated' : 'platform.membership_deactivated', 'user_account', (string) $link->getKey(), $actor, [
                'account_id' => $link->account_id, 'target_user_id' => $link->user_id, 'reason' => $this->trim($reason),
            ]);
            $this->permissions->forget();
        });
    }

    private function guardLink(User $actor, UserAccount $link): void
    {
        if ($link->user_id === $actor->getKey()) {
            $this->fail('membership', 'self_membership');
        }

        $this->guardAccount(Account::query()->findOrFail($link->account_id));
    }

    /** Memberships of the platform account are the platform administrators: they are never changed here. */
    private function guardAccount(Account $account): void
    {
        if ($account->type === AccountType::Admin) {
            $this->fail('membership', 'platform_account_locked');
        }
    }

    private function guardRole(PlatformRole $role): void
    {
        if (! $role->is_active || ! $role->is_assignable || $role->is_system) {
            $this->fail('platform_role_id', 'role_not_assignable');
        }
    }

    private function reason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }
    }

    private function trim(string $reason): string
    {
        return mb_substr(trim($reason), 0, 255);
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('admin.membership_errors.'.$key)]);
    }
}
