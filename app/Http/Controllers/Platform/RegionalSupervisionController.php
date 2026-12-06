<?php

namespace App\Http\Controllers\Platform;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\RegionalSupervisorDistrict;
use App\Models\User;
use App\Services\Admin\PlatformAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegionalSupervisionController extends Controller
{
    public function index(): View
    {
        return view('admin.supervisors', [
            'links' => RegionalSupervisorDistrict::query()->with(['user:id,first_name,last_name,email', 'districtLocation:id,code,name'])->orderBy('created_at')->get(),
            'districts' => Location::query()->where('location_type', LocationType::District->value)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'district_location_id' => ['required', 'uuid']]);
        $user = User::query()->where('email', $data['email'])->first() ?? throw ValidationException::withMessages(['email' => __('community.user_not_found')]);
        $admin->assignSupervisor($request->user(), $user, $data['district_location_id']);

        return back()->with('status', __('crud.messages.created'));
    }

    public function destroy(Request $request, string $link, PlatformAdminService $admin): RedirectResponse
    {
        $admin->removeSupervisor($request->user(), RegionalSupervisorDistrict::query()->findOrFail($link));

        return back()->with('status', __('crud.messages.deleted'));
    }
}
