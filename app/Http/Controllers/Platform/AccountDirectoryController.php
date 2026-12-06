<?php

namespace App\Http\Controllers\Platform;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\Admin\PlatformAdminService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Platform view of accounts: directory data only, never business records.
 */
class AccountDirectoryController extends Controller
{
    public function index(Request $request, AuditLogger $audit)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', 'in:tenant,branch,admin'], 'status' => ['nullable', Rule::enum(AccountStatus::class)]]);

        $accounts = Account::query()->select(['id', 'code', 'name', 'type', 'status'])
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'ilike', '%'.addcslashes($t, '%_\\').'%')->orWhere('code', 'ilike', '%'.addcslashes($t, '%_\\').'%')))
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')->orderBy('id')->paginate(50)->withQueryString();

        $audit->record('platform_accounts_listed', 'account', '*', $request->user(), ['page' => $accounts->currentPage()]);

        return $request->expectsJson() ? response()->json($accounts) : view('admin.accounts', ['accounts' => $accounts, 'filters' => $f]);
    }

    public function show(Account $account)
    {
        $members = DB::table('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->leftJoin('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.account_id', $account->getKey())->orderBy('u.first_name')
            ->get(['u.first_name', 'u.last_name', 'u.email', 'ua.status', 'r.name as role']);

        return view('admin.account', ['account' => $account, 'members' => $members]);
    }

    public function status(Request $request, Account $account, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AccountStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $admin->setAccountStatus($request->user(), $account, AccountStatus::from($data['status']), $data['reason']);

        return back()->with('status', __('crud.messages.updated'));
    }
}
