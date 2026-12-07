<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Enums\MccDeliverySourceType;
use App\Enums\MccMilkManifestStatus;
use App\Enums\MccMilkTestOutcome;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Credits the milk of an accepted delivery to the farmers who supplied it.
 *
 *  - direct delivery: the whole gate volume to the source, if its (delivery-level) test is accepted;
 *  - umucunda delivery: the declared litres of every line whose test is accepted, per farmer,
 *    from an ACCEPTED manifest. Every line must have a decided test (own or delivery-level).
 *
 * All-or-nothing, once per delivery (re-crediting is refused), never more than gate volume + tolerance.
 * Each credit event records the delivery, manifest and test result it came from.
 */
class CreditService
{
    public function __construct(private readonly AuditLogger $audit, private readonly Notifier $notifier) {}

    /**
     * What still stands between a delivery and its crediting, in order. Read-only; mirrors the rules of credit().
     *
     * @return array{steps: list<array{key: string, state: string, detail: ?string}>, ready: bool, credited: bool}
     */
    public function checklist(MccGateDelivery $delivery): array
    {
        $credited = MccCreditEvent::query()->where('mcc_gate_delivery_id', $delivery->getKey())->exists();
        $steps = [['key' => 'recorded', 'state' => 'done', 'detail' => null]];
        $blocked = false;

        if ($delivery->source_type !== MccDeliverySourceType::Direct) {
            $manifest = MccMilkManifest::query()->where('gate_delivery_id', $delivery->getKey())->first();
            $state = $manifest?->status === MccMilkManifestStatus::Accepted ? 'done' : ($manifest?->status === MccMilkManifestStatus::Rejected ? 'blocked' : 'todo');
            $steps[] = ['key' => 'manifest', 'state' => $state, 'detail' => $manifest === null ? 'none' : $manifest->status->value];
            $blocked = $state !== 'done';
        }

        $tests = $this->testState($delivery);
        $steps[] = ['key' => 'tests', 'state' => $tests['state'], 'detail' => $tests['detail']];
        $blocked = $blocked || $tests['state'] !== 'done';
        $steps[] = ['key' => 'credit', 'state' => $credited ? 'done' : ($blocked ? 'todo' : 'ready'), 'detail' => null];

        return ['steps' => $steps, 'ready' => ! $credited && ! $blocked, 'credited' => $credited];
    }

    /** @return array{state: string, detail: ?string} */
    private function testState(MccGateDelivery $delivery): array
    {
        $any = MccMilkTestResult::query()->where('mcc_gate_delivery_id', $delivery->getKey())->exists();

        if ($delivery->source_type === MccDeliverySourceType::Direct) {
            $test = $this->latestDecided($delivery->getKey(), null);

            return match (true) {
                $test === null => ['state' => 'todo', 'detail' => $any ? 'pending' : 'none'],
                $test->outcome === MccMilkTestOutcome::Accepted => ['state' => 'done', 'detail' => 'accepted'],
                default => ['state' => 'blocked', 'detail' => 'rejected'],
            };
        }

        $manifest = MccMilkManifest::query()->where('gate_delivery_id', $delivery->getKey())->first();
        $lines = $manifest?->mccManifestLines()->get() ?? collect();
        $undecided = 0;
        $accepted = 0;

        foreach ($lines as $line) {
            $test = $this->latestDecided($delivery->getKey(), $line->getKey()) ?? $this->latestDecided($delivery->getKey(), null);
            $test === null ? $undecided++ : ($test->outcome === MccMilkTestOutcome::Accepted ? $accepted++ : null);
        }

        return match (true) {
            $lines->isEmpty() => ['state' => 'todo', 'detail' => $any ? 'pending' : 'none'],
            $undecided > 0 => ['state' => 'todo', 'detail' => 'lines_pending'],
            $accepted === 0 => ['state' => 'blocked', 'detail' => 'rejected'],
            default => ['state' => 'done', 'detail' => 'accepted'],
        };
    }

    /**
     * @return Collection<int, MccCreditEvent>
     *
     * @throws ValidationException
     */
    public function credit(MccGateDelivery $delivery, User $user): Collection
    {
        return DB::transaction(function () use ($delivery, $user) {
            DB::table('mcc_gate_deliveries')->where('id', $delivery->getKey())->lockForUpdate()->first();
            $delivery = MccGateDelivery::query()->findOrFail($delivery->getKey());

            if ($delivery->mcc_account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('owner_only');
            }

            if (MccCreditEvent::query()->where('mcc_gate_delivery_id', $delivery->getKey())->exists()) {
                $this->fail('already_credited');
            }

            $credits = $delivery->source_type === MccDeliverySourceType::Direct
                ? $this->directCredits($delivery)
                : $this->manifestCredits($delivery);

            if ($credits === []) {
                $this->fail('nothing_to_credit');
            }

            $total = array_reduce($credits, fn ($c, $x) => bcadd($c, $x['volume'], 3), '0');

            if (bccomp($total, Tolerance::ceiling((string) $delivery->gate_volume_litres), 3) > 0) {
                $this->fail('declared_exceeds_gate');
            }

            $events = collect($credits)->map(function ($c) use ($delivery, $user) {
                $event = (new MccCreditEvent)->forceFill([
                    'mcc_account_id' => $delivery->mcc_account_id,
                    'farmer_account_id' => $c['farmer'],
                    'mcc_gate_delivery_id' => $delivery->getKey(),
                    'mcc_milk_manifest_id' => $c['manifest'],
                    'mcc_milk_test_result_id' => $c['test'],
                    'volume_credited_litres' => $c['volume'],
                ]);
                $event->save();

                $this->audit->record('credit-events.created', 'mcc_credit_events', (string) $event->getKey(), $user, [
                    'delivery_id' => $delivery->getKey(), 'farmer_account_id' => $c['farmer'], 'volume' => $c['volume'],
                ]);

                return $event;
            });

            $this->audit->record('gate-deliveries.credited', 'mcc_gate_deliveries', (string) $delivery->getKey(), $user, ['events' => $events->count(), 'total_litres' => $total]);

            foreach ($events->pluck('farmer_account_id')->unique() as $farmerId) {
                $this->notifier->toAccountMembers($farmerId, ['view_collections', 'mcc_view_own_operations', 'mcc_view_operations'], __('dairy.delivery_notify.credited_title'), __('dairy.delivery_notify.credited_body'), exceptUserId: $user->getKey());
            }

            return $events;
        });
    }

    /** @return list<array{farmer: string, volume: string, manifest: ?string, test: string}> */
    private function directCredits(MccGateDelivery $delivery): array
    {
        $test = $this->latestDecided($delivery->getKey(), null);

        if ($test === null) {
            $this->fail('test_pending');
        }

        return $test->outcome === MccMilkTestOutcome::Accepted
            ? [['farmer' => $delivery->source_account_id, 'volume' => bcadd((string) $delivery->gate_volume_litres, '0', 3), 'manifest' => null, 'test' => $test->getKey()]]
            : [];
    }

    /** @return list<array{farmer: string, volume: string, manifest: ?string, test: string}> */
    private function manifestCredits(MccGateDelivery $delivery): array
    {
        $manifest = MccMilkManifest::query()->where('gate_delivery_id', $delivery->getKey())->first();

        if ($manifest === null || $manifest->status !== MccMilkManifestStatus::Accepted) {
            $this->fail('manifest_not_accepted');
        }

        $byFarmer = [];

        foreach ($manifest->mccManifestLines()->orderBy('id')->get() as $line) {
            $test = $this->latestDecided($delivery->getKey(), $line->getKey()) ?? $this->latestDecided($delivery->getKey(), null);

            if ($test === null) {
                $this->fail('test_pending');
            }

            if ($test->outcome !== MccMilkTestOutcome::Accepted) {
                continue;
            }

            $f = $line->farmer_supplier_account_id;
            $byFarmer[$f] ??= ['farmer' => $f, 'volume' => '0', 'manifest' => $manifest->getKey(), 'test' => $test->getKey()];
            $byFarmer[$f]['volume'] = bcadd($byFarmer[$f]['volume'], bcadd((string) $line->declared_litres, '0', 3), 3);
        }

        return array_values($byFarmer);
    }

    /** Latest DECIDED test of a line (or, with null, of the delivery as a whole). */
    private function latestDecided(string $deliveryId, ?string $lineId): ?MccMilkTestResult
    {
        return MccMilkTestResult::query()
            ->where('mcc_gate_delivery_id', $deliveryId)
            ->where('outcome', '!=', MccMilkTestOutcome::Pending->value)
            ->when($lineId === null, fn ($q) => $q->whereNull('manifest_line_id'), fn ($q) => $q->where('manifest_line_id', $lineId))
            ->orderByDesc('tested_at')->orderByDesc('id')->first();
    }

    private function fail(string $key): never
    {
        throw ValidationException::withMessages(['credit' => __("resources.errors.{$key}")]);
    }
}
