<?php

namespace App\Services\Admin;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\Account;
use App\Models\PlatformRole;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Ask for a role" workflow. A member of an account asks for a requestable role (config/role_requests.php); nothing changes until
 * somebody with the authority answers. There is no table of its own: every step is an audit-trail entry
 * (role_request.created / approved / declined) so the whole history is preserved and a request is "open" until an answer exists.
 *
 * Answering as a platform administrator is upgrade-only: the new role must hold everything the current one does, so approving never
 * removes access, and it never grants a system or non-assignable role.
 */
class RoleRequestService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
        private readonly PermissionService $permissions,
        private readonly ActiveAccountContext $context,
    ) {}

    /** @return list<string> */
    public function requestableSlugs(): array
    {
        return config('role_requests.requestable');
    }

    /** The requester's active assignment in the account, or null. */
    private function assignment(User $user, string $accountId): ?object
    {
        return DB::table('user_accounts as ua')->join('accounts as a', 'a.id', '=', 'ua.account_id')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.user_id', $user->getKey())->where('ua.account_id', $accountId)->where('ua.status', 'active')->where('a.type', 'tenant')->where('a.status', 'active')
            ->first(['ua.id', 'ua.platform_role_id', 'r.slug as role_slug']);
    }

    /** Requestable roles this person could ask for in the account now (not held, not already asked for). */
    public function available(User $user, string $accountId): array
    {
        $assignment = $this->assignment($user, $accountId);

        if ($assignment === null || ! $this->permissions->membership($user, $accountId)) {
            return [];
        }

        return PlatformRole::query()->whereIn('slug', $this->requestableSlugs())->where('is_active', true)->where('is_assignable', true)->where('is_system', false)->orderBy('name')->get()
            ->filter(fn (PlatformRole $role) => $role->slug !== $assignment->role_slug && $this->ruleAllows($role->slug, $accountId) && ! $this->isOpen($assignment->id, $role->slug)
                && array_diff($this->permissions->accountPermissionsOfRole($assignment->platform_role_id), $this->permissions->accountPermissionsOfRole($role->getKey())) === [])
            ->values()->all();
    }

    /** Account-level conditions of a requestable role (config/role_requests.php `rules`). */
    public function ruleAllows(string $slug, string $accountId): bool
    {
        $rules = config('role_requests.rules.'.$slug, []);

        if (! empty($rules['collection_centre_only']) && ! Account::query()->whereKey($accountId)->collectionCentres()->exists()) {
            return false;
        }

        if (! empty($rules['only_when_no_manager']) && DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.account_id', $accountId)->where('ua.status', 'active')->whereIn('r.slug', ['admin', 'manager', 'system_admin'])->exists()) {
            return false;
        }

        return true;
    }

    public function canRequest(User $user): bool
    {
        $account = $this->context->accountId();

        return $account !== null && $this->available($user, $account) !== [];
    }

    /**
     * @throws ValidationException
     */
    public function request(User $user, string $accountId, string $slug, ?string $note): string
    {
        $role = collect($this->available($user, $accountId))->firstWhere('slug', $slug);

        if ($role === null) {
            throw ValidationException::withMessages(['role' => __('admin.role_request.not_available')]);
        }

        $assignment = $this->assignment($user, $accountId);
        $note = $note === null ? null : mb_substr(trim($note), 0, (int) config('role_requests.note_max_length'));

        $entry = DB::transaction(function () use ($user, $accountId, $role, $assignment, $note) {
            DB::table('user_accounts')->where('id', $assignment->id)->lockForUpdate()->first();

            if ($this->isOpen($assignment->id, $role->slug)) {
                throw ValidationException::withMessages(['role' => __('admin.role_request.already_open')]);
            }

            return $this->audit->record('role_request.created', 'user_account', $assignment->id, $user, ['account_id' => $accountId, 'user_id' => $user->getKey(), 'role' => $role->slug, 'role_before' => $assignment->role_slug, 'note' => $note]);
        });

        $this->tellPlatformAdministrators();

        return (string) $entry->getKey();
    }

    /**
     * Open requests, oldest first, for the platform administrators' page.
     *
     * @return list<object{id: string, user_account_id: string, account_id: string, account_name: string, user_name: string, role: string, role_before: string, note: ?string, requested_at: string}>
     */
    public function open(): array
    {
        $rows = DB::select("select l.id, l.entity_id as user_account_id, l.changes->>'account_id' as account_id, l.changes->>'user_id' as user_id, a.name as account_name, u.name as user_name, u.phone as user_phone,
                l.changes->>'role' as role, l.changes->>'role_before' as role_before, l.changes->>'note' as note, l.created_at as requested_at
            from audit_logs l join accounts a on a.id = (l.changes->>'account_id')::uuid join users u on u.id = (l.changes->>'user_id')::uuid
            where l.action = 'role_request.created'
              and not exists (select 1 from audit_logs d where d.action in ('role_request.approved', 'role_request.declined') and d.changes->>'request_id' = l.id::text)
            order by l.created_at");

        foreach ($rows as $row) {
            $row->onboarding_match = $row->role === 'manager' ? $this->onboardingMatch($row->account_id, $row->user_phone) : null;
        }

        return array_values($rows);
    }

    /**
     * Evidence for the platform administrator, never a decision: does the requester's phone match the manager named on the account's
     * approved onboarding record? 'match', 'mismatch', or 'none' when the account has no approved onboarding record.
     */
    private function onboardingMatch(string $accountId, ?string $phone): string
    {
        $recorded = DB::table('mcc_onboarding_submissions')->where('linked_account_id', $accountId)->where('review_status', 'approved')->latest('created_at')->value('manager_phone');

        if ($recorded === null) {
            return 'none';
        }

        $tail = fn (?string $n) => substr(preg_replace('/\D/', '', (string) $n), -9);

        return $phone !== null && $tail($phone) !== '' && $tail($phone) === $tail($recorded) ? 'match' : 'mismatch';
    }

    /** Requests of this user that are still open or were answered, newest first. */
    public function historyOf(User $user, string $accountId): array
    {
        return DB::select("select l.id, l.changes->>'role' as role, l.created_at,
                coalesce((select d.action from audit_logs d where d.action in ('role_request.approved', 'role_request.declined') and d.changes->>'request_id' = l.id::text limit 1), 'open') as outcome
            from audit_logs l where l.action = 'role_request.created' and l.changes->>'user_id' = ? and l.changes->>'account_id' = ? order by l.created_at desc limit 10", [$user->getKey(), $accountId]);
    }

    private function isOpen(string $userAccountId, string $slug): bool
    {
        return DB::table('audit_logs as l')->where('l.action', 'role_request.created')->where('l.entity_id', $userAccountId)->whereRaw("l.changes->>'role' = ?", [$slug])
            ->whereNotExists(fn ($q) => $q->from('audit_logs as d')->whereIn('d.action', ['role_request.approved', 'role_request.declined'])->whereRaw("d.changes->>'request_id' = l.id::text"))->exists();
    }

    /**
     * Answers an open request as a platform administrator.
     *
     * @throws ValidationException
     */
    public function decide(User $admin, string $requestId, bool $approve, ?string $reason): void
    {
        if (! $this->permissions->platformCan($admin, 'platform.users.manage')) {
            throw ValidationException::withMessages(['request' => __('admin.role_request.forbidden')]);
        }

        $request = collect($this->open())->firstWhere('id', $requestId) ?? throw ValidationException::withMessages(['request' => __('admin.role_request.gone')]);

        if (! $approve && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => __('admin.role_request.reason_required')]);
        }

        if ($request->user_id === (string) $admin->getKey() || DB::table('user_accounts')->where('user_id', $admin->getKey())->where('account_id', $request->account_id)->where('status', 'active')->exists()) {
            $this->audit->record('role_request.self_decision_refused', 'user_account', $request->user_account_id, $admin, ['request_id' => $request->id]);

            throw ValidationException::withMessages(['request' => __('admin.role_request.self_decision')]);
        }

        if ($approve && $request->onboarding_match !== null && $request->onboarding_match !== 'match' && mb_strlen(trim((string) $reason)) < 3) {
            throw ValidationException::withMessages(['reason' => __('admin.role_request.reason_required_unverified')]);
        }

        if ($approve && config('role_requests.rules.'.$request->role.'.reason_required_on_approval') && mb_strlen(trim((string) $reason)) < 3) {
            throw ValidationException::withMessages(['reason' => __('admin.role_request.reason_required_approval')]);
        }

        DB::transaction(function () use ($admin, $request, $approve, $reason) {
            $assignment = DB::table('user_accounts')->where('id', $request->user_account_id)->lockForUpdate()->first();
            $role = PlatformRole::query()->where('slug', $request->role)->first();

            if ($approve) {
                if ($assignment === null || $assignment->status !== 'active' || $role === null || ! in_array($role->slug, $this->requestableSlugs(), true) || ! $role->is_active || ! $role->is_assignable || $role->is_system) {
                    throw ValidationException::withMessages(['request' => __('admin.role_request.gone')]);
                }

                if (! $this->ruleAllows($role->slug, (string) $assignment->account_id)) {
                    throw ValidationException::withMessages(['request' => __('admin.role_request.not_eligible')]);
                }

                if (array_diff($this->permissions->accountPermissionsOfRole($assignment->platform_role_id), $this->permissions->accountPermissionsOfRole($role->getKey())) !== []) {
                    throw ValidationException::withMessages(['request' => __('admin.role_request.would_remove_access')]);
                }

                $before = $assignment->role;
                DB::table('user_accounts')->where('id', $assignment->id)->update(['platform_role_id' => $role->getKey(), 'role' => $role->slug, 'updated_by' => $admin->getKey()]);
                $this->audit->record('role_assigned', 'user_account', $assignment->id, $admin, ['account_id' => $assignment->account_id, 'target_user_id' => $assignment->user_id, 'role_before' => $before, 'role_after' => $role->slug, 'via' => 'role_request']);
            }

            $this->audit->record($approve ? 'role_request.approved' : 'role_request.declined', 'user_account', $request->user_account_id, $admin, ['request_id' => $request->id, 'role' => $request->role, 'account_id' => $request->account_id, 'requester_id' => $request->user_id, 'onboarding_match' => $request->onboarding_match, 'reason' => $reason === null ? null : mb_substr(trim($reason), 0, 300)]);
        });

        $this->permissions->forget();
        $requester = DB::table('user_accounts')->where('id', $request->user_account_id)->value('user_id');

        if ($requester !== null) {
            $this->notifier->send($requester, __($approve ? 'admin.role_request.approved_title' : 'admin.role_request.declined_title'), __($approve ? 'admin.role_request.approved_body' : 'admin.role_request.declined_body'));
        }
    }

    private function tellPlatformAdministrators(): void
    {
        $users = User::query()->whereIn('id', DB::table('user_accounts as ua')->join('accounts as a', 'a.id', '=', 'ua.account_id')->where('a.type', 'admin')->where('ua.status', 'active')->select('ua.user_id'))->get();

        foreach ($users as $user) {
            if ($this->permissions->platformCan($user, 'platform.users.manage')) {
                $this->notifier->send($user->getKey(), __('admin.role_request.new_title'), __('admin.role_request.new_body'));
            }
        }
    }
}
