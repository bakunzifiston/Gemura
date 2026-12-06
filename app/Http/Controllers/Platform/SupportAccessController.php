<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveAccount;
use App\Models\Account;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Explicit, audited, READ-ONLY platform access to one account's records.
 */
class SupportAccessController extends Controller
{
    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'account_id' => ['required', 'uuid', Rule::exists('accounts', 'id')],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'duration_minutes' => ['sometimes', 'integer', 'min:'.config('permissions.support.min_minutes'), 'max:'.config('permissions.support.max_minutes')],
        ]);

        $minutes = (int) ($data['duration_minutes'] ?? config('permissions.support.default_minutes'));
        $expiresAt = now()->addMinutes($minutes);

        $request->session()->put(EnsureActiveAccount::SUPPORT_KEY, $data['account_id']);
        $request->session()->put(EnsureActiveAccount::SUPPORT_EXPIRES_KEY, $expiresAt->getTimestamp());

        $audit->record('support_access_started', 'account', $data['account_id'], $request->user(), [
            'reason' => $data['reason'],
            'duration_minutes' => $minutes,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        return response()->json([
            'support_account_id' => $data['account_id'],
            'read_only' => true,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    public function destroy(Request $request, AuditLogger $audit): JsonResponse
    {
        $accountId = $request->session()->pull(EnsureActiveAccount::SUPPORT_KEY);
        $request->session()->forget(EnsureActiveAccount::SUPPORT_EXPIRES_KEY);

        if ($accountId !== null && Account::query()->whereKey($accountId)->exists()) {
            $audit->record('support_access_ended', 'account', $accountId, $request->user());
        }

        return response()->json(['support_account_id' => null]);
    }
}
