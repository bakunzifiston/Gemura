<?php

namespace App\Services\Admin;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Authorization\RoleAssignmentDenied;
use App\Authorization\RoleAssignmentService;
use App\Enums\AccountMembershipStatus;
use App\Enums\UserAccountStatus;
use App\Models\AccountMembership;
use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Team management of the ACTIVE account. A membership is two rows (user_accounts + account_memberships);
 * both are always written together. Role grants obey the same anti-escalation rules as role assignment.
 */
class MemberService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly RoleAssignmentService $roles,
        private readonly ActiveAccountContext $context,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Adds an existing, active user to the active account with a role.
     *
     * @throws ValidationException
     */
    public function add(User $actor, User $target, PlatformRole $role): UserAccount
    {
        $accountId = $this->context->requireAccountId();
        $mine = $this->permissions->accountPermissions($actor, $accountId);

        if (! in_array('members.create', $mine, true) || ! in_array('members.assign_roles', $mine, true)) {
            $this->fail('email', 'members_forbidden');
        }

        try {
            $this->roles->assertGrantable($role, $mine);
        } catch (RoleAssignmentDenied $e) {
            $this->audit->record('member_add_denied', 'account', $accountId, $actor, ['reason' => $e->reason, 'role' => $role->slug]);
            $this->fail('platform_role_id', 'role.'.$e->reason, 'authorization');
        }

        if (! $target->isActive()) {
            $this->fail('email', 'user_inactive');
        }

        return DB::transaction(function () use ($actor, $target, $role, $accountId) {
            DB::table('accounts')->where('id', $accountId)->lockForUpdate()->first();

            $hasAssignment = UserAccount::query()->where('account_id', $accountId)->where('user_id', $target->getKey())->exists();
            $membership = AccountMembership::query()->where('account_id', $accountId)->where('user_id', $target->getKey())->first();

            if ($hasAssignment || ($membership !== null && $membership->status !== AccountMembershipStatus::Active)) {
                $this->fail('email', 'already_member');
            }

            $link = (new UserAccount)->forceFill([
                'user_id' => $target->getKey(), 'account_id' => $accountId, 'role' => $role->slug, 'platform_role_id' => $role->getKey(),
                'status' => UserAccountStatus::Active, 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $link->save();

            // A recovered ACTIVE membership without any role (it gives no access) is completed by giving it the role the owner chooses;
            // nothing is assigned automatically.
            if ($membership === null) {
                (new AccountMembership)->forceFill([
                    'account_id' => $accountId, 'user_id' => $target->getKey(), 'status' => AccountMembershipStatus::Active, 'member_since' => now(),
                    'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
                ])->save();
            } else {
                $this->audit->record('member_role_completed', 'account_membership', (string) $membership->getKey(), $actor, ['account_id' => $accountId, 'target_user_id' => $target->getKey(), 'role' => $role->slug]);
            }

            $this->audit->record('member_added', 'user_account', (string) $link->getKey(), $actor, ['account_id' => $accountId, 'target_user_id' => $target->getKey(), 'role' => $role->slug]);
            $this->permissions->forget();

            return $link;
        });
    }

    /** Deactivates or reactivates a member (both rows). Never yourself; never someone who outranks you. */
    public function setActive(User $actor, UserAccount $link, bool $active): void
    {
        $accountId = $this->context->requireAccountId();
        $mine = $this->permissions->accountPermissions($actor, $accountId);

        if ($link->account_id !== $accountId || ! in_array('members.edit', $mine, true)) {
            $this->fail('member', 'members_forbidden');
        }

        if ($link->user_id === $actor->getKey()) {
            $this->fail('member', 'self_status');
        }

        try {
            $this->roles->assertNotOutranking($link, $mine);
        } catch (RoleAssignmentDenied $e) {
            $this->audit->record('member_status_denied', 'user_account', (string) $link->getKey(), $actor, ['reason' => $e->reason]);
            $this->fail('member', 'role.'.$e->reason, 'authorization');
        }

        DB::transaction(function () use ($actor, $link, $active, $accountId) {
            $link->forceFill(['status' => $active ? UserAccountStatus::Active : UserAccountStatus::Inactive, 'updated_by' => $actor->getKey()])->save();
            AccountMembership::query()->where('account_id', $accountId)->where('user_id', $link->user_id)
                ->update(['status' => $active ? 'active' : 'inactive', 'updated_by' => $actor->getKey(), 'updated_at' => now()]);
            $this->audit->record($active ? 'member_reactivated' : 'member_deactivated', 'user_account', (string) $link->getKey(), $actor, ['account_id' => $accountId, 'target_user_id' => $link->user_id]);
            $this->permissions->forget();
        });
    }

    private function fail(string $field, string $key, string $file = 'resources'): never
    {
        $path = $file === 'authorization' ? "authorization.{$key}" : "resources.errors.{$key}";

        throw ValidationException::withMessages([$field => __($path)]);
    }
}
