<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Enums\MccDeliverySourceType;
use App\Enums\MccMilkManifestStatus;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A manifest is the route operator's (umucunda's) declaration of whose milk is in a delivery.
 * draft → submitted → accepted | rejected; a rejected manifest can be reopened to draft.
 * Timestamps stay on the row and every transition is audited, so the history is preserved.
 */
class MccMilkManifestService extends DefaultResourceService
{
    public function __construct(AuditLogger $audit, private readonly Notifier $notifier)
    {
        parent::__construct($audit);
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($creating) {
            $delivery = MccGateDelivery::query()->findOrFail($data['gate_delivery_id']);

            if ($active !== $delivery->mcc_account_id && $active !== $delivery->source_account_id) {
                $this->fail('gate_delivery_id', 'not_a_party');
            }

            if (! in_array($delivery->source_type, [MccDeliverySourceType::UmucundaA, MccDeliverySourceType::UmucundaB], true)) {
                $this->fail('gate_delivery_id', 'manifest_umucunda_only');
            }

            if (MccMilkManifest::query()->where('gate_delivery_id', $delivery->getKey())->exists()) {
                $this->fail('gate_delivery_id', 'manifest_exists');
            }

            $data += [
                'mcc_account_id' => $delivery->mcc_account_id,
                'umucunda_supplier_account_id' => $delivery->source_account_id,
                'status' => MccMilkManifestStatus::Draft->value,
                'manifest_ref' => $this->generateRef(),
            ];
        } else {
            $this->assertParty($model, $active);

            if ($model->status !== MccMilkManifestStatus::Draft) {
                $this->fail('route_metadata', 'manifest_locked');
            }
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return $model->status === MccMilkManifestStatus::Draft ? [] : ['manifest_not_draft'];
    }

    // ----------------------------------------------------------------- workflow

    public function submit(MccMilkManifest $manifest, User $user): MccMilkManifest
    {
        return $this->transition($manifest, MccMilkManifestStatus::Submitted, $user, function (MccMilkManifest $m, string $active) {
            $this->assertParty($m, $active);
            $this->mustBe($m, MccMilkManifestStatus::Draft);

            $lines = $m->mccManifestLines()->get(['farmer_supplier_account_id', 'declared_litres']);

            if ($lines->isEmpty()) {
                $this->fail('status', 'manifest_no_lines');
            }

            $suppliers = Counterparties::suppliersOf($m->mcc_account_id);

            if ($lines->contains(fn ($l) => ! in_array($l->farmer_supplier_account_id, $suppliers, true))) {
                $this->fail('status', 'line_farmer_invalid');
            }

            $gate = (string) $m->gateDelivery()->value('gate_volume_litres');

            if (bccomp((string) $lines->sum('declared_litres'), Tolerance::ceiling($gate), 3) > 0) {
                $this->fail('status', 'declared_exceeds_gate');
            }

            return ['submitted_at' => now()];
        });
    }

    public function accept(MccMilkManifest $manifest, User $user): MccMilkManifest
    {
        return $this->transition($manifest, MccMilkManifestStatus::Accepted, $user, function (MccMilkManifest $m, string $active) {
            $this->assertMcc($m, $active);
            $this->mustBe($m, MccMilkManifestStatus::Submitted);

            return ['accepted_at' => now()];
        });
    }

    public function reject(MccMilkManifest $manifest, string $reason, User $user): MccMilkManifest
    {
        return $this->transition($manifest, MccMilkManifestStatus::Rejected, $user, function (MccMilkManifest $m, string $active) use ($reason) {
            $this->assertMcc($m, $active);
            $this->mustBe($m, MccMilkManifestStatus::Submitted);

            if (trim($reason) === '') {
                $this->fail('reason', 'reason_required');
            }

            return ['rejected_at' => now(), 'rejection_reason' => trim($reason)];
        }, ['reason' => $reason]);
    }

    public function reopen(MccMilkManifest $manifest, User $user): MccMilkManifest
    {
        return $this->transition($manifest, MccMilkManifestStatus::Draft, $user, function (MccMilkManifest $m, string $active) {
            $this->assertMcc($m, $active);
            $this->mustBe($m, MccMilkManifestStatus::Rejected);

            return [];
        });
    }

    /**
     * @param  callable(MccMilkManifest, string): array<string, mixed>  $guard  validates and returns extra attributes
     * @param  array<string, mixed>  $context
     */
    private function transition(MccMilkManifest $manifest, MccMilkManifestStatus $to, User $user, callable $guard, array $context = []): MccMilkManifest
    {
        return DB::transaction(function () use ($manifest, $to, $user, $guard, $context) {
            DB::table('mcc_milk_manifests')->where('id', $manifest->getKey())->lockForUpdate()->first();
            $manifest = MccMilkManifest::query()->findOrFail($manifest->getKey());
            $from = $manifest->status;

            $extra = $guard($manifest, app(ActiveAccountContext::class)->requireAccountId());
            $manifest->forceFill(['status' => $to] + $extra)->save();

            $this->audit->record('manifests.'.$to->value, 'mcc_milk_manifests', (string) $manifest->getKey(), $user, ['from' => $from->value, 'to' => $to->value] + $context);

            $this->tell($manifest, $to, $user);

            return $manifest;
        });
    }

    /** The other party hears about each step: the MCC when a manifest is submitted, the operator for every decision. */
    private function tell(MccMilkManifest $manifest, MccMilkManifestStatus $to, User $user): void
    {
        $submitted = $to === MccMilkManifestStatus::Submitted;

        $this->notifier->toAccountMembers(
            $submitted ? $manifest->mcc_account_id : $manifest->umucunda_supplier_account_id,
            ['view_collections', 'mcc_view_own_operations', 'mcc_view_operations'],
            __("dairy.manifest_notify.{$to->value}_title"),
            __("dairy.manifest_notify.{$to->value}_body"),
            exceptUserId: $user->getKey(),
        );
    }

    private function mustBe(MccMilkManifest $m, MccMilkManifestStatus $expected): void
    {
        if ($m->status !== $expected) {
            $this->fail('status', 'transition_not_allowed');
        }
    }

    private function assertMcc(MccMilkManifest $m, string $active): void
    {
        if ($m->mcc_account_id !== $active) {
            $this->fail('status', 'owner_only');
        }
    }

    private function assertParty(MccMilkManifest $m, string $active): void
    {
        if ($m->mcc_account_id !== $active && $m->umucunda_supplier_account_id !== $active) {
            $this->fail('status', 'not_a_party');
        }
    }

    /** MF-YYYYMMDD-XXXXXX, unique across all accounts (DB constraint), retried on collision. */
    private function generateRef(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $ref = 'MF-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            if (! DB::table('mcc_milk_manifests')->where('manifest_ref', $ref)->exists()) {
                return $ref;
            }
        }

        throw ValidationException::withMessages(['manifest_ref' => __('resources.errors.code_generation_failed')]);
    }
}
