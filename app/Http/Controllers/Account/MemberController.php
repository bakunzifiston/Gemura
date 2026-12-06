<?php

namespace App\Http\Controllers\Account;

use App\Authorization\ActiveAccountContext;
use App\Http\Controllers\Controller;
use App\Models\PlatformRole;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Admin\MemberService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(ActiveAccountContext $context): View
    {
        Gate::authorize('account.can', 'members.view');
        $accountId = $context->requireAccountId();

        $members = UserAccount::query()->with(['user:id,first_name,last_name,email,phone', 'platformRole:id,name,slug'])
            ->where('account_id', $accountId)->orderBy('created_at')->get();

        return view('admin.members', [
            'members' => $members,
            'roles' => PlatformRole::query()->where('is_active', true)->where('is_assignable', true)->where('is_system', false)->orderBy('name')->get(['id', 'name', 'slug']),
            'canManage' => Gate::allows('account.can', 'members.edit'),
            'canAdd' => Gate::allows('account.can', 'members.create') && Gate::allows('account.members.assign_roles'),
            'me' => auth()->id(),
        ]);
    }

    public function store(Request $request, MemberService $members): RedirectResponse
    {
        Gate::authorize('account.can', 'members.create');
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'platform_role_id' => ['required', 'uuid']]);

        $target = User::query()->where('email', $data['email'])->first() ?? throw ValidationException::withMessages(['email' => __('community.user_not_found')]);
        $role = PlatformRole::query()->find($data['platform_role_id']) ?? throw ValidationException::withMessages(['platform_role_id' => __('validation.exists', ['attribute' => 'platform_role_id'])]);

        $members->add($request->user(), $target, $role);

        return redirect()->route('members.index')->with('status', __('crud.messages.created'));
    }

    public function status(Request $request, string $link, MemberService $members, ActiveAccountContext $context): RedirectResponse
    {
        Gate::authorize('account.can', 'members.edit');
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $record = UserAccount::query()->where('account_id', $context->requireAccountId())->findOrFail($link);

        $members->setActive($request->user(), $record, (bool) $data['active']);

        return redirect()->route('members.index')->with('status', __('crud.messages.updated'));
    }
}
