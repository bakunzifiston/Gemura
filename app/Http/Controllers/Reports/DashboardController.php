<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Same dashboard as the home page, kept at its own address for existing links. */
    public function account(Request $request, DashboardService $dashboard): View
    {
        return view('dashboard.index', ['user' => $request->user(), 'data' => $dashboard->build($request->user())]);
    }

    /** Platform-level counts only: no business records of any account. */
    public function platform(Request $request, DashboardService $dashboard): View
    {
        abort_unless(Gate::allows('platform.accounts.view'), 403);

        return view('dashboard.index', ['user' => $request->user(), 'data' => $dashboard->build($request->user(), true), 'heading' => __('dashboard.platform')]);
    }
}
