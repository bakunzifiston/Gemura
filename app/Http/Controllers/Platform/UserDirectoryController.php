<?php

namespace App\Http\Controllers\Platform;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\PlatformAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Only identification and status columns are read: never hashes, tokens, ID numbers or ID photos. */
class UserDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::enum(UserStatus::class)]]);
        $like = fn (string $t) => '%'.addcslashes($t, '%_\\').'%';

        $users = User::query()->select(['id', 'first_name', 'last_name', 'email', 'phone', 'status', 'kyc_status', 'last_login', 'created_at'])
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('first_name', 'ilike', $like($t))->orWhere('last_name', 'ilike', $like($t))->orWhere('email', 'ilike', $like($t))->orWhere('phone', 'ilike', $like($t))))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('first_name')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.users', ['users' => $users, 'filters' => $f]);
    }

    public function status(Request $request, string $user, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $admin->setUserStatus($request->user(), User::query()->findOrFail($user), UserStatus::from($data['status']), $data['reason']);

        return back()->with('status', __('crud.messages.updated'));
    }
}
