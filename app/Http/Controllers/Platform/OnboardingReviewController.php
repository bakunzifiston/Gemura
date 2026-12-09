<?php

namespace App\Http\Controllers\Platform;

use App\Enums\MccOnboardingReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\MccOnboardingSubmission;
use App\Services\Admin\MccOnboardingWizard;
use App\Services\Admin\PlatformAdminService;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Submissions contain personal data: the national ID number is masked, the raw payload is never shown. */
class OnboardingReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::enum(MccOnboardingReviewStatus::class)]])['status'] ?? null;

        return view('admin.onboarding', [
            'items' => MccOnboardingSubmission::query()->select(['id', 'submission_code', 'business_name', 'final_decision', 'pass_count', 'review_status', 'created_at'])
                ->when($status, fn ($q, $s) => $q->where('review_status', $s))->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Request $request, string $submission, AuditLogger $audit, MccOnboardingWizard $wizard): View
    {
        $record = MccOnboardingSubmission::query()->findOrFail($submission);
        $audit->record('platform.onboarding_viewed', 'mcc_onboarding_submissions', (string) $record->getKey(), $request->user());

        return view('admin.onboarding-show', ['s' => $record, 'details' => $wizard->details($wizard->payloadOf($record))]);
    }

    public function review(Request $request, string $submission, PlatformAdminService $admin): RedirectResponse
    {
        $data = $request->validate(['review_status' => ['required', Rule::enum(MccOnboardingReviewStatus::class)], 'review_notes' => ['nullable', 'string', 'max:1000']]);
        $password = $admin->reviewOnboarding($request->user(), MccOnboardingSubmission::query()->findOrFail($submission), MccOnboardingReviewStatus::from($data['review_status']), $data['review_notes'] ?? null);

        return back()->with('status', __('crud.messages.updated'))->with('temporary_password', $password);
    }

    public function edit(Request $request, string $submission, MccOnboardingWizard $wizard, AuditLogger $audit): View
    {
        $record = MccOnboardingSubmission::query()->findOrFail($submission);
        $audit->record('platform.onboarding_viewed', 'mcc_onboarding_submissions', (string) $record->getKey(), $request->user(), ['for' => 'edit']);
        $draft = $wizard->draftFromPayload($wizard->payloadOf($record));
        $maskedId = str_repeat('•', max(0, mb_strlen($record->manager_id_number) - 3)).mb_substr($record->manager_id_number, -3);
        $draft['top']['managerIdNumber'] = '';

        return view('admin.onboarding-edit', ['s' => $record, 'wizard' => $wizard, 'draft' => $draft, 'maskedId' => $maskedId, 'result' => $wizard->assessment($draft)]);
    }

    public function update(Request $request, string $submission, MccOnboardingWizard $wizard, PlatformAdminService $admin): RedirectResponse
    {
        $record = MccOnboardingSubmission::query()->findOrFail($submission);
        $edit = $wizard->applyEdit($wizard->payloadOf($record), $request->all());

        if (blank($edit['payload']['businessName'] ?? null) || blank($edit['payload']['managerFirstName'] ?? null) || blank($edit['payload']['managerLastName'] ?? null)) {
            throw ValidationException::withMessages(['draft' => __('mcc_wizard.names_required')]);
        }

        $edit['payload']['managerIdNumber'] = $edit['payload']['managerIdNumber'] ?: $record->manager_id_number;

        if (($problem = $wizard->problem($edit['payload'])) !== null) {
            throw ValidationException::withMessages(['draft' => $problem]);
        }

        $admin->updateOnboarding($request->user(), $record, $edit['payload'], $edit['changed'], $edit['assessment']);

        return redirect()->route('platform.onboarding.show', $record->getKey())->with('status', __('crud.messages.updated'));
    }
}
