<?php

namespace App\Http\Middleware;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\Account;
use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Installs the validated active account for this request. The id comes from the
 * session only and is re-validated (membership, role, statuses) on every request.
 */
class EnsureActiveAccount
{
    public const SESSION_KEY = 'active_account_id';

    public const SUPPORT_KEY = 'support_account_id';

    public const SUPPORT_EXPIRES_KEY = 'support_expires_at';

    public function __construct(
        private readonly ActiveAccountContext $context,
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $this->context->clear();
        $this->permissions->forget();
        $user = $request->user();

        abort_if($user === null, 401);

        if ($supportId = $request->session()->get(self::SUPPORT_KEY)) {
            return $this->handleSupport($request, $next, $supportId);
        }

        $accountId = $request->session()->get(self::SESSION_KEY);

        if ($accountId === null || $this->permissions->membership($user, $accountId) === null) {
            $request->session()->forget(self::SESSION_KEY);

            // "optional": pages that work without an account (they simply show less).
            if ($mode === 'optional') {
                return $next($request);
            }

            abort_if($request->expectsJson(), 403, __('authorization.no_active_account'));

            return redirect()->route('account.select');
        }

        $this->context->setAccount($accountId);

        return $next($request);
    }

    public function terminate(): void
    {
        $this->context->clear();
        $this->permissions->forget();
    }

    private function handleSupport(Request $request, Closure $next, string $supportId): Response
    {
        $user = $request->user();

        // Time limit is absolute (not sliding). A missing/garbled expiry is treated as expired.
        $expiresAt = (int) $request->session()->get(self::SUPPORT_EXPIRES_KEY, 0);

        if ($expiresAt <= now()->getTimestamp()) {
            $request->session()->forget([self::SUPPORT_KEY, self::SUPPORT_EXPIRES_KEY]);
            $this->audit->record('support_access_expired', 'account', $supportId, $user);

            abort(403, __('authorization.support_expired'));
        }

        abort_unless($this->permissions->platformCan($user, 'platform.account_data.view'), 403);
        abort_unless($request->isMethodSafe(), 403, __('authorization.support_read_only'));
        abort_unless(Account::query()->whereKey($supportId)->exists(), 403);

        $this->context->setSupport($supportId);
        $this->audit->record('support_access_request', 'account', $supportId, $user, [
            'method' => $request->method(),
            'route' => $request->route()?->getName() ?? $request->path(),
        ]);

        return $next($request);
    }
}
