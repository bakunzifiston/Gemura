<?php

namespace App\Http\Controllers\Account;

use App\Authorization\ActiveAccountContext;
use App\Authorization\RoleAssignmentDenied;
use App\Authorization\RoleAssignmentService;
use App\Http\Controllers\Controller;
use App\Models\PlatformRole;
use App\Models\UserAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class MemberRoleController extends Controller
{
    public function update(Request $request, string $member, ActiveAccountContext $context, RoleAssignmentService $roles): JsonResponse
    {
        Gate::authorize('account.members.assign_roles');

        $data = $request->validate(['platform_role_id' => ['required', 'uuid']]);

        // The member must belong to the ACTIVE account; otherwise it does not exist for this user.
        abort_unless(Str::isUuid($member), 404);
        $target = UserAccount::query()->where('account_id', $context->requireAccountId())->findOrFail($member);

        $role = PlatformRole::query()->find($data['platform_role_id']);
        abort_if($role === null, 422, __('validation.exists', ['attribute' => 'platform_role_id']));

        try {
            $updated = $roles->assign($request->user(), $target, $role);
        } catch (RoleAssignmentDenied $e) {
            return response()->json(['message' => __("authorization.role.{$e->reason}"), 'reason' => $e->reason], 403);
        }

        return response()->json(['id' => $updated->id, 'role' => $updated->role, 'platform_role_id' => $updated->platform_role_id]);
    }
}
