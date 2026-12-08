<?php

namespace App\Http\Controllers\Account;

use App\Authorization\ActiveAccountContext;
use App\Http\Controllers\Controller;
use App\Services\Admin\RoleRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleRequestController extends Controller
{
    public function create(Request $request, ActiveAccountContext $context, RoleRequestService $requests): View
    {
        $account = $context->requireAccountId();

        return view('admin.role-request', ['roles' => $requests->available($request->user(), $account), 'history' => $requests->historyOf($request->user(), $account)]);
    }

    public function store(Request $request, ActiveAccountContext $context, RoleRequestService $requests): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:'.config('role_requests.note_max_length')]]);

        $requests->request($request->user(), $context->requireAccountId(), $data['role'], $data['note'] ?? null);

        return redirect()->route('account.role-request')->with('status', __('admin.role_request.sent'));
    }
}
