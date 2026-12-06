<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Enums\MccMilkTestOutcome;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MccMilkTestResult;
use App\Models\MilkRejectionReason;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Quality tests belong to the receiving MCC. A test is created pending and decided exactly once;
 * a decided test is evidence and is never edited or deleted (a retest is a new record).
 */
class MccMilkTestResultService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $delivery = MccGateDelivery::query()->findOrFail($this->value($model, $data, 'mcc_gate_delivery_id'));

        if ($delivery->mcc_account_id !== $active) {
            $this->fail('mcc_gate_delivery_id', 'owner_only');
        }

        if (! $creating && $model->outcome !== MccMilkTestOutcome::Pending) {
            $this->fail('detail', 'test_decided');
        }

        if (filled($lineId = $this->value($model, $data, 'manifest_line_id'))) {
            $belongs = MccManifestLine::query()->whereKey($lineId)->whereHas('manifest', fn ($m) => $m->where('gate_delivery_id', $delivery->getKey()))->exists();

            if (! $belongs) {
                $this->fail('manifest_line_id', 'line_not_in_delivery');
            }
        }

        if (isset($data['detail'])) {
            $data['detail'] = $this->validDetail($data['detail']);
        }

        if ($creating) {
            $data['outcome'] = MccMilkTestOutcome::Pending->value;
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return $model->outcome === MccMilkTestOutcome::Pending ? [] : ['test_decided'];
    }

    /**
     * Decides a pending test: accepted, or rejected with a cause.
     */
    public function decide(MccMilkTestResult $test, MccMilkTestOutcome $outcome, ?string $cause, User $user): MccMilkTestResult
    {
        return DB::transaction(function () use ($test, $outcome, $cause, $user) {
            DB::table('mcc_milk_test_results')->where('id', $test->getKey())->lockForUpdate()->first();
            $test = MccMilkTestResult::query()->with('mccGateDelivery')->findOrFail($test->getKey());

            if ($test->mccGateDelivery->mcc_account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('outcome', 'owner_only');
            }

            if ($test->outcome !== MccMilkTestOutcome::Pending || $outcome === MccMilkTestOutcome::Pending) {
                $this->fail('outcome', 'test_decided');
            }

            $cause = filled($cause) ? trim($cause) : null;

            if ($outcome === MccMilkTestOutcome::Rejected) {
                $this->assertValidCause($cause);
            } else {
                $cause = null;
            }

            $test->forceFill(['outcome' => $outcome, 'rejection_cause' => $cause, 'tested_at' => now(), 'tested_by_user_id' => $user->getKey()])->save();

            $this->audit->record('test-results.'.$outcome->value, 'mcc_milk_test_results', (string) $test->getKey(), $user, ['delivery_id' => $test->mcc_gate_delivery_id, 'cause' => $cause]);

            return $test;
        });
    }

    /** When rejection reasons are configured the cause must be one of the active ones. */
    private function assertValidCause(?string $cause): void
    {
        if ($cause === null || mb_strlen($cause) < 3) {
            $this->fail('rejection_cause', 'cause_required');
        }

        $active = MilkRejectionReason::query()->where('is_active', true)->pluck('name');

        if ($active->isNotEmpty() && ! $active->contains($cause)) {
            $this->fail('rejection_cause', 'cause_unknown');
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array<string, mixed>
     */
    private function validDetail(array $detail): array
    {
        $allowed = config('dairy.test_detail_keys');

        foreach ($detail as $key => $value) {
            $type = $allowed[$key] ?? null;
            $ok = match ($type) {
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'string' => is_string($value) && mb_strlen($value) <= 200,
                default => false,
            };

            if (! $ok) {
                $this->fail('detail', 'detail_invalid');
            }
        }

        return $detail;
    }
}
