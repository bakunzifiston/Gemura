<?php

namespace App\Http\Controllers;

use App\Services\Reports\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        return view('dashboard.index', ['user' => $request->user(), 'data' => $dashboard->build($request->user())]);
    }
}
