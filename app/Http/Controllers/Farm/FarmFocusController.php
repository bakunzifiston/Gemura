<?php

namespace App\Http\Controllers\Farm;

use App\Enums\FarmProductionMode;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Services\Farm\FarmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FarmFocusController extends Controller
{
    public function store(Request $request, Farm $farm, FarmService $service): RedirectResponse
    {
        $this->authorize('update', $farm);

        $data = $request->validate([
            'species_id' => ['required', 'uuid', Rule::exists('species', 'id')],
            'modes' => ['required', 'array', 'min:1'],
            'modes.*' => [Rule::enum(FarmProductionMode::class)],
        ]);

        $service->setFocus($farm, $data['species_id'], array_map(fn ($m) => FarmProductionMode::from($m), $data['modes']), $request->user());

        return redirect()->route('farms.show', $farm)->with('status', __('crud.messages.updated'));
    }

    public function destroy(Request $request, Farm $farm, string $species, FarmService $service): RedirectResponse
    {
        $this->authorize('update', $farm);
        abort_unless(Str::isUuid($species), 404);

        $service->removeFocus($farm, $species, $request->user());

        return redirect()->route('farms.show', $farm)->with('status', __('crud.messages.deleted'));
    }
}
