<?php

namespace App\Http\Controllers\Account;

use App\Authorization\PermissionService;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveAccount;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountSwitchController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        return view('account.select', [
            'accounts' => $this->permissions->accessibleAccounts($request->user()),
            'activeId' => $request->session()->get(EnsureActiveAccount::SESSION_KEY),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $accountId = $request->validate(['account_id' => ['required', 'uuid']])['account_id'];
        $user = $request->user();

        // Only accounts with a fully valid assignment can be selected; anything else is refused alike.
        if ($this->permissions->membership($user, $accountId) === null) {
            $this->audit->record('account_switch_denied', 'account', $accountId, $user);
            abort(403, __('authorization.not_a_member'));
        }

        $previous = $request->session()->get(EnsureActiveAccount::SESSION_KEY);
        $request->session()->forget([EnsureActiveAccount::SUPPORT_KEY, EnsureActiveAccount::SUPPORT_EXPIRES_KEY]);
        $request->session()->put(EnsureActiveAccount::SESSION_KEY, $accountId);

        $this->audit->record('account_switched', 'account', $accountId, $user, ['previous_account_id' => $previous]);

        return redirect()->route('home');
    }
}
