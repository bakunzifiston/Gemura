<?php

namespace App\Http\Controllers\Dairy;

use App\Enums\MccMilkTestOutcome;
use App\Http\Controllers\Controller;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\MccStaffShift;
use App\Services\Dairy\CreditService;
use App\Services\Dairy\MccMilkManifestService;
use App\Services\Dairy\MccMilkTestResultService;
use App\Services\Dairy\MccStaffShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * State-changing actions of the MCC workflow. Business rules are in the services;
 * this class authorizes and translates HTTP.
 */
class MccWorkflowController extends Controller
{
    public function credit(Request $request, MccGateDelivery $delivery, CreditService $credits): RedirectResponse
    {
        $this->authorize('credit', $delivery);
        $credits->credit($delivery, $request->user());

        return redirect()->route('gate-deliveries.show', $delivery)->with('status', __('dairy.credited'));
    }

    public function submitManifest(Request $request, MccMilkManifest $manifest, MccMilkManifestService $service): RedirectResponse
    {
        $this->authorize('submit', $manifest);
        $service->submit($manifest, $request->user());

        return $this->back($manifest);
    }

    public function acceptManifest(Request $request, MccMilkManifest $manifest, MccMilkManifestService $service): RedirectResponse
    {
        $this->authorize('decide', $manifest);
        $service->accept($manifest, $request->user());

        return $this->back($manifest);
    }

    public function rejectManifest(Request $request, MccMilkManifest $manifest, MccMilkManifestService $service): RedirectResponse
    {
        $this->authorize('decide', $manifest);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->reject($manifest, $data['reason'], $request->user());

        return $this->back($manifest);
    }

    public function reopenManifest(Request $request, MccMilkManifest $manifest, MccMilkManifestService $service): RedirectResponse
    {
        $this->authorize('decide', $manifest);
        $service->reopen($manifest, $request->user());

        return $this->back($manifest);
    }

    public function decideTest(Request $request, MccMilkTestResult $test, MccMilkTestResultService $service): RedirectResponse
    {
        $this->authorize('decide', $test);

        $data = $request->validate([
            'outcome' => ['required', Rule::in([MccMilkTestOutcome::Accepted->value, MccMilkTestOutcome::Rejected->value])],
            'rejection_cause' => ['nullable', 'string', 'max:500'],
        ]);

        $service->decide($test, MccMilkTestOutcome::from($data['outcome']), $data['rejection_cause'] ?? null, $request->user());

        return redirect()->route('test-results.show', $test)->with('status', __('crud.messages.updated'));
    }

    public function endShift(Request $request, MccStaffShift $shift, MccStaffShiftService $service): RedirectResponse
    {
        $this->authorize('end', $shift);
        $service->end($shift, $request->user());

        return redirect()->route('staff-shifts.show', $shift)->with('status', __('crud.messages.updated'));
    }

    private function back(MccMilkManifest $manifest): RedirectResponse
    {
        return redirect()->route('manifests.show', $manifest)->with('status', __('crud.messages.updated'));
    }
}
