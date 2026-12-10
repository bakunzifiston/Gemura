<?php

namespace App\Services\Finance;

use App\Authorization\PermissionService;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The global payroll payment safety switch. Payments can be recorded only when BOTH the server setting
 * (finance.payroll_payments_enabled, env PAYROLL_PAYMENTS_ENABLED, default off) and the audited platform switch are on.
 * The platform switch has no table: its state is the latest `platform.payroll_payments_switch_changed` audit entry, so every
 * change is recorded with who, when and why, and with no entry at all the switch is OFF (fail closed).
 */
class PayrollPaymentSwitch
{
    public const ACTION = 'platform.payroll_payments_switch_changed';

    public const PERMISSION = 'platform.payroll.switch';

    private const LOCK_KEY = 731_005;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PermissionService $permissions,
    ) {}

    /** The server ceiling and the platform switch must both be on. No role can override this. */
    public function isEnabled(): bool
    {
        return $this->serverAllows() && $this->platformState();
    }

    public function serverAllows(): bool
    {
        return (bool) config('finance.payroll_payments_enabled');
    }

    /** The audited platform switch alone: false until an administrator turns it on. */
    public function platformState(): bool
    {
        return ($this->lastChange()?->changes['to'] ?? null) === 'enabled';
    }

    public function lastChange(): ?AuditLog
    {
        return AuditLog::query()->where('action', self::ACTION)->latest('created_at')->latest('id')->first();
    }

    /** @return Collection<int, array{at: Carbon, by: ?string, to: string, reason: ?string}> */
    public function history(int $limit = 15)
    {
        return AuditLog::query()->where('action', self::ACTION)->latest('created_at')->latest('id')->limit($limit)->get()->map(fn (AuditLog $l) => [
            'at' => $l->created_at, 'by' => $l->user_id === null ? null : User::query()->whereKey($l->user_id)->value('name'),
            'to' => (string) ($l->changes['to'] ?? ''), 'reason' => $l->changes['reason'] ?? null,
        ]);
    }

    /**
     * Turns the platform switch on or off. Only a platform administrator holding platform.payroll.switch; a reason is required;
     * turning it ON is refused while the server setting is off.
     *
     * @throws ValidationException
     */
    public function change(User $actor, bool $enable, string $reason): void
    {
        if (! $this->permissions->platformCan($actor, self::PERMISSION)) {
            $this->fail('switch', 'forbidden');
        }

        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }

        if ($enable && ! $this->serverAllows()) {
            $this->audit->record('platform.payroll_payments_switch_refused', 'payroll_payments_switch', 'payroll_payments', $actor, ['to' => 'enabled', 'why' => 'server_setting_off']);
            $this->fail('switch', 'server_setting_off');
        }

        DB::transaction(function () use ($actor, $enable, $reason) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK_KEY]);

            if ($this->platformState() === $enable) {
                $this->fail('switch', 'no_change');
            }

            $this->audit->record(self::ACTION, 'payroll_payments_switch', 'payroll_payments', $actor, [
                'from' => $enable ? 'disabled' : 'enabled', 'to' => $enable ? 'enabled' : 'disabled', 'reason' => mb_substr(trim($reason), 0, 255),
            ]);
        });
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('finance.payroll_switch.errors.'.$key)]);
    }
}
