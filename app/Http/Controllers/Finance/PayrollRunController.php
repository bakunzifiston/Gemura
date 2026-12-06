<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Services\Finance\PayrollRunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayrollRunController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', PayrollRun::class);

        return view('finance.run-create', ['periods' => PayrollPeriod::query()->orderByDesc('start_date')->get(['id', 'period_name'])]);
    }

    public function store(Request $request, PayrollRunService $runs): RedirectResponse
    {
        $this->authorize('create', PayrollRun::class);

        $data = $request->validate([
            'run_name' => ['nullable', 'string', 'max:200'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'payment_terms_days' => ['required', 'integer', 'between:0,365'],
            'period_id' => ['nullable', 'uuid', Rule::exists('payroll_periods', 'id')],
        ]);

        $run = $runs->generate($data, $request->user());

        return redirect()->route('payroll-runs.show', $run)->with('status', __('finance.payroll.generated'));
    }
}
