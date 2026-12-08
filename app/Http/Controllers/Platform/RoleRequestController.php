<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Admin\RoleRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleRequestController extends Controller
{
    public function index(RoleRequestService $requests): View
    {
        return view('admin.role-requests', ['requests' => $requests->open()]);
    }

    public function decide(Request $request, string $id, RoleRequestService $requests): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,decline'], 'reason' => ['nullable', 'string', 'max:300']]);

        $requests->decide($request->user(), $id, $data['decision'] === 'approve', $data['reason'] ?? null);

        return redirect()->route('platform.role-requests.index')->with('status', __('crud.messages.updated'));
    }
}
