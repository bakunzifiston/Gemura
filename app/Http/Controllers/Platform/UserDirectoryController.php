<?php

namespace App\Http\Controllers\Platform;

use App\Enums\KycStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Admin\PlatformAdminService;
use App\Services\Admin\PlatformMembershipService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Only identification and status columns are read: never hashes, tokens, ID numbers or ID photos. */
class UserDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::enum(UserStatus::class)], 'membership' => ['nullable', Rule::in(['none', 'no_role', 'multiple'])], 'kyc' => ['nullable', Rule::enum(KycStatus::class)]]);
        $like = fn (string $t) => '%'.addcslashes($t, '%_\\').'%';

        $users = User::query()->select(['id', 'first_name', 'last_name', 'email', 'phone', 'status', 'kyc_status', 'kyc_rejection_reason', 'last_login', 'created_at'])
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('first_name', 'ilike', $like($t))->orWhere('last_name', 'ilike', $like($t))->orWhere('email', 'ilike', $like($t))->orWhere('phone', 'ilike', $like($t))))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['kyc'] ?? null, fn ($q, $k) => $q->where('kyc_status', $k))
            ->when(($f['membership'] ?? null) === 'none', fn ($q) => $q->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('user_accounts')->whereColumn('user_accounts.user_id', 'users.id'))
                ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('account_memberships')->whereColumn('account_memberships.user_id', 'users.id')))
            ->when(($f['membership'] ?? null) === 'no_role', fn ($q) => $q->where(fn ($w) => $w->whereExists(fn ($e) => $e->select(DB::raw(1))->from('user_accounts')->whereColumn('user_accounts.user_id', 'users.id')->whereNull('user_accounts.platform_role_id'))
                ->orWhereExists(fn ($e) => $e->select(DB::raw(1))->from('account_memberships as m')->whereColumn('m.user_id', 'users.id')
                    ->whereNotExists(fn ($x) => $x->select(DB::raw(1))->from('user_accounts as ua')->whereColumn('ua.user_id', 'm.user_id')->whereColumn('ua.account_id', 'm.account_id')))))
            ->when(($f['membership'] ?? null) === 'multiple', fn ($q) => $q->whereRaw('(select count(*) from user_accounts ua where ua.user_id = users.id) > 1'))
            ->orderBy('first_name')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.users', [
            'users' => $users, 'filters' => $f,
            'memberships' => $memberships = $this->membershipsOf($users->pluck('id')->all()),
            'mccs' => $this->mccsOf($users->pluck('id')->all(), $memberships),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function status(Request $request, string $user, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $admin->setUserStatus($request->user(), User::query()->findOrFail($user), UserStatus::from($data['status']), $data['reason']);

        return back()->with('status', __('crud.messages.updated'));
    }

    public function kyc(Request $request, string $user, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['kyc_status' => ['required', Rule::enum(KycStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $admin->setKycStatus($request->user(), User::query()->findOrFail($user), KycStatus::from($data['kyc_status']), $data['reason']);

        return back()->with('status', __('admin.kyc_saved'));
    }

    public function addMembership(Request $request, string $user, PlatformMembershipService $memberships): RedirectResponse
    {
        $data = $request->validate(['account' => ['required', 'string', 'max:150'], 'platform_role_id' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:255']]);
        $account = $this->resolveAccount($data['account']);
        $role = PlatformRole::query()->find($data['platform_role_id']) ?? throw ValidationException::withMessages(['platform_role_id' => __('admin.membership_errors.role_not_assignable')]);
        $memberships->add($request->user(), User::query()->findOrFail($user), $account, $role, $data['reason']);

        return back()->with('status', __('admin.membership_saved'));
    }

    public function changeMembershipRole(Request $request, string $link, PlatformMembershipService $memberships): RedirectResponse
    {
        $data = $request->validate(['platform_role_id' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:255']]);
        $role = PlatformRole::query()->find($data['platform_role_id']) ?? throw ValidationException::withMessages(['platform_role_id' => __('admin.membership_errors.role_not_assignable')]);
        $memberships->changeRole($request->user(), UserAccount::query()->findOrFail($link), $role, $data['reason']);

        return back()->with('status', __('admin.membership_saved'));
    }

    public function membershipStatus(Request $request, string $link, PlatformMembershipService $memberships): RedirectResponse
    {
        $data = $request->validate(['active' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:255']]);
        $memberships->setActive($request->user(), UserAccount::query()->findOrFail($link), (bool) $data['active'], $data['reason']);

        return back()->with('status', __('admin.membership_saved'));
    }

    /** Roles an administrator may hand out here: active, assignable, never system roles. */
    private function assignableRoles(): Collection
    {
        return PlatformRole::query()->where('is_active', true)->where('is_assignable', true)->where('is_system', false)->orderBy('name')->get(['id', 'name']);
    }

    /** The account is given by id, or typed by name or code; it must match exactly one account. */
    private function resolveAccount(string $typed): Account
    {
        $typed = trim($typed);
        $matches = Str::isUuid($typed)
            ? Account::query()->whereKey($typed)->get()
            : Account::query()->where(fn ($q) => $q->whereRaw('lower(name) = ?', [mb_strtolower($typed)])->orWhereRaw('lower(code) = ?', [mb_strtolower($typed)]))->limit(2)->get();

        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['account' => __($matches->isEmpty() ? 'admin.membership_errors.account_not_found' : 'admin.membership_errors.account_ambiguous')]);
        }

        return $matches->first();
    }

    /**
     * The MCC(s) of each listed user: an MCC they belong to, or one their account supplies (active supplier relationship).
     *
     * @param  list<string>  $userIds
     * @param  Collection<string, Collection<int, object>>  $memberships
     * @return Collection<string, Collection<string, string>> user id => [MCC id => name]
     */
    private function mccsOf(array $userIds, Collection $memberships): Collection
    {
        $centres = Account::query()->collectionCentres()->select('accounts.id');

        $supplied = DB::table('user_accounts as ua')
            ->join('suppliers_customers as sc', fn ($j) => $j->on('sc.supplier_account_id', '=', 'ua.account_id')->where('sc.relationship_status', 'active'))
            ->join('accounts as c', 'c.id', '=', 'sc.customer_account_id')
            ->whereIn('ua.user_id', $userIds)->whereIn('c.id', $centres)
            ->get(['ua.user_id', 'c.id', 'c.name']);

        $own = Account::query()->collectionCentres()->whereIn('accounts.id', $memberships->flatten()->pluck('account_id')->unique()->all())->pluck('accounts.name', 'accounts.id');

        $result = $supplied->groupBy('user_id')->map(fn ($rows) => $rows->pluck('name', 'id'));

        foreach ($memberships as $userId => $rows) {
            foreach ($rows->whereIn('account_id', $own->keys()->all()) as $row) {
                $result[$userId] = ($result[$userId] ?? collect())->put($row->account_id, $own[$row->account_id]);
            }
        }

        return $result->map(fn ($names) => $names->sort());
    }

    /**
     * Accounts and roles of the listed users, from the existing tables: user_accounts (role), account_memberships (status).
     * A membership with no role row (or no role) is flagged, never hidden.
     *
     * @param  list<string>  $userIds
     * @return Collection<string, Collection<int, object>>
     */
    private function membershipsOf(array $userIds): Collection
    {
        $withRole = DB::table('user_accounts as ua')
            ->join('accounts as a', 'a.id', '=', 'ua.account_id')
            ->leftJoin('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->leftJoin('account_memberships as m', fn ($j) => $j->on('m.account_id', '=', 'ua.account_id')->on('m.user_id', '=', 'ua.user_id'))
            ->whereIn('ua.user_id', $userIds)
            ->get(['ua.id as link_id', 'ua.user_id', 'a.id as account_id', 'a.name as account_name', 'a.code as account_code', 'a.type as account_type', 'ua.status as link_status', 'm.status as membership_status', 'r.id as role_id', 'r.name as role_name']);

        $withoutRole = DB::table('account_memberships as m')
            ->join('accounts as a', 'a.id', '=', 'm.account_id')
            ->whereIn('m.user_id', $userIds)
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('user_accounts as ua')->whereColumn('ua.user_id', 'm.user_id')->whereColumn('ua.account_id', 'm.account_id'))
            ->get(['m.user_id', 'a.id as account_id', 'a.name as account_name', 'a.code as account_code', 'a.type as account_type', 'm.status as membership_status']);

        return $withRole->map(fn ($r) => (object) ['link_id' => $r->link_id, 'user_id' => $r->user_id, 'account_id' => $r->account_id, 'account_name' => $r->account_name, 'account_type' => $r->account_type, 'status' => $r->membership_status ?? $r->link_status, 'role_id' => $r->role_id, 'role_name' => $r->role_name])
            ->concat($withoutRole->map(fn ($r) => (object) ['link_id' => null, 'user_id' => $r->user_id, 'account_id' => $r->account_id, 'account_name' => $r->account_name, 'account_type' => $r->account_type, 'status' => $r->membership_status, 'role_id' => null, 'role_name' => null]))
            ->sortBy(fn ($r) => mb_strtolower($r->account_name))->groupBy('user_id');
    }
}
