<?php

namespace App\Authorization;

use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Changes a member's role inside an account. See ROLE_AND_PERMISSION_MODEL.md §5.
 */
class RoleAssignmentService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @throws RoleAssignmentDenied
     */
    public function assign(User $actor, UserAccount $target, PlatformRole $role): UserAccount
    {
        $accountId = $target->account_id;

        try {
            $this->guard($actor, $target, $role, $accountId);
        } catch (RoleAssignmentDenied $e) {
            $this->audit->record('role_assignment_denied', 'user_account', (string) $target->getKey(), $actor, [
                'reason' => $e->reason,
                'requested_role' => $role->slug,
                'account_id' => $accountId,
            ]);

            throw $e;
        }

        return DB::transaction(function () use ($actor, $target, $role) {
            $before = $target->role;

            // platform_role_id is authoritative; the legacy text column is kept in sync.
            $target->forceFill(['platform_role_id' => $role->getKey(), 'role' => $role->slug, 'updated_by' => $actor->getKey()])->save();

            $this->audit->record('role_assigned', 'user_account', (string) $target->getKey(), $actor, [
                'account_id' => $target->account_id,
                'target_user_id' => $target->user_id,
                'role_before' => $before,
                'role_after' => $role->slug,
            ]);

            return $target;
        });
    }

    private function guard(User $actor, UserAccount $target, PlatformRole $role, string $accountId): void
    {
        $actorPermissions = $this->permissions->accountPermissions($actor, $accountId);

        if (! in_array('members.assign_roles', $actorPermissions, true)) {
            throw new RoleAssignmentDenied('missing_permission');
        }

        if ($target->user_id === $actor->getKey()) {
            throw new RoleAssignmentDenied('self_assignment');
        }

        $this->assertGrantable($role, $actorPermissions);
        $this->assertNotOutranking($target, $actorPermissions);
    }

    /**
     * The role is active, assignable, not a system role, and holds nothing the actor lacks.
     *
     * @param  list<string>  $actorPermissions
     *
     * @throws RoleAssignmentDenied
     */
    public function assertGrantable(PlatformRole $role, array $actorPermissions): void
    {
        if (! $role->is_active || ! $role->is_assignable) {
            throw new RoleAssignmentDenied('role_not_assignable');
        }

        if ($role->is_system) {
            throw new RoleAssignmentDenied('system_role');
        }

        if (array_diff($this->permissions->accountPermissionsOfRole($role->getKey()), $actorPermissions) !== []) {
            throw new RoleAssignmentDenied('privilege_escalation');
        }
    }

    /**
     * The member's current role holds nothing the actor lacks.
     *
     * @param  list<string>  $actorPermissions
     *
     * @throws RoleAssignmentDenied
     */
    public function assertNotOutranking(UserAccount $target, array $actorPermissions): void
    {
        $current = $target->platform_role_id;

        if ($current !== null && array_diff($this->permissions->accountPermissionsOfRole($current), $actorPermissions) !== []) {
            throw new RoleAssignmentDenied('target_outranks_actor');
        }
    }
}
