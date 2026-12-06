<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Models\PigBatch;
use App\Services\Farm\PigBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PigBatchAdjustmentController extends Controller
{
    public function store(Request $request, PigBatch $batch, PigBatchService $service): RedirectResponse
    {
        $this->authorize('update', $batch);

        $data = $request->validate([
            'new_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $service->adjustHeadCount($batch, (int) $data['new_count'], $data['reason'], $request->user());

        return redirect()->route('pigs.show', $batch)->with('status', __('crud.messages.updated'));
    }
}
