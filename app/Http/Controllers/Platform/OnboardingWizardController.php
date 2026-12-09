<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Admin\MccOnboardingWizard;
use App\Services\Admin\PlatformAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The seven-step MCC onboarding wizard for platform staff. The draft is kept in the session until the last step is submitted. */
class OnboardingWizardController extends Controller
{
    public function __construct(private readonly MccOnboardingWizard $wizard) {}

    public function show(?int $step = null): View|RedirectResponse
    {
        $step ??= 1;
        abort_unless(isset($this->wizard->sections()[$step]), 404);
        $draft = $this->wizard->draft();

        return view('admin.onboarding-wizard', [
            'wizard' => $this->wizard, 'step' => $step, 'fields' => $this->wizard->sections()[$step]['fields'], 'draft' => $draft,
            'progress' => $this->wizard->progress($draft), 'missing' => $this->wizard->missingByStep($draft), 'result' => $this->wizard->assessment($draft),
            'hasDraft' => $draft !== [],
        ]);
    }

    public function save(Request $request, int $step, PlatformAdminService $admin): RedirectResponse
    {
        abort_unless(isset($this->wizard->sections()[$step]), 404);
        $this->wizard->save($step, $request->all());
        $last = $this->wizard->stepCount();

        if ($request->input('go') === 'back') {
            return redirect()->route('platform.onboarding.create', max(1, $step - 1));
        }

        if ($step < $last) {
            return redirect()->route('platform.onboarding.create', $request->input('go') === 'stay' ? $step : $step + 1);
        }

        $draft = $this->wizard->draft();
        $missing = $this->wizard->missingByStep($draft);

        if ($missing !== []) {
            return redirect()->route('platform.onboarding.create', array_key_first($missing))->withErrors(['draft' => __('mcc_wizard.incomplete', ['steps' => implode(', ', array_keys($missing))])]);
        }

        $payload = $this->wizard->payload($draft);
        if (($problem = $this->wizard->problem($payload)) !== null) {
            throw ValidationException::withMessages(['draft' => $problem]);
        }

        $submission = $admin->createOnboarding($request->user(), $payload, $this->wizard->assessment($draft));
        $this->wizard->clear();

        return redirect()->route('platform.onboarding.show', $submission->getKey())->with('status', __('admin.onboarding_created'));
    }

    public function clear(): RedirectResponse
    {
        $this->wizard->clear();

        return redirect()->route('platform.onboarding.create')->with('status', __('mcc_wizard.draft_cleared'));
    }

    public function locations(Request $request): JsonResponse
    {
        $parent = $request->validate(['parent' => ['nullable', 'uuid']])['parent'] ?? null;

        return response()->json($this->wizard->locations($parent));
    }
}
