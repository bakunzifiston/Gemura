<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Admin\DataHealthService;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Read-only: where owners, roles and account links are missing. No row is changed from this page. */
class DataHealthController extends Controller
{
    public function index(Request $request, DataHealthService $health, AuditLogger $audit): View
    {
        $audit->record('platform.data_health_viewed', 'account', '*', $request->user(), []);

        return view('admin.data-health', ['health' => $health->summary()]);
    }
}
