<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MccGateDeliveryService extends DefaultResourceService
{
    public function __construct(AuditLogger $audit, private readonly Notifier $notifier)
    {
        parent::__construct($audit);
    }

    /** The source account hears that its delivery was recorded. */
    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        if ($creating) {
            $this->notifier->toAccountMembers($model->source_account_id, ['view_collections', 'mcc_view_own_operations', 'mcc_view_operations'], __('dairy.delivery_notify.recorded_title'), __('dairy.delivery_notify.recorded_body'), exceptUserId: $user->getKey());
        }
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($creating) {
            $data['mcc_account_id'] = $active;
            $data['recorded_by_user_id'] = $user->getKey();
        } elseif ($model->mcc_account_id !== $active) {
            // The source account may see its delivery but only the receiving MCC corrects it.
            $this->fail('gate_volume_litres', 'owner_only');
        }

        $mcc = $data['mcc_account_id'] ?? $model->mcc_account_id;
        $source = $this->value($model, $data, 'source_account_id');

        if ($source === $mcc) {
            $this->fail('source_account_id', 'same_party');
        }

        // The relationship matters when a delivery is recorded or its source changes; correcting notes later must not fail
        // just because the supplier relationship was deactivated in the meantime.
        if (($creating || $source !== $model->source_account_id) && ! in_array($source, Counterparties::suppliersOf($mcc), true)) {
            $this->fail('source_account_id', 'no_relationship');
        }

        if (Carbon::parse($this->value($model, $data, 'arrived_at'))->gt(now()->addMinutes(5))) {
            $this->fail('arrived_at', 'date_in_future');
        }

        if (! $creating && $this->isReferenced($model) && $this->changesIdentity($model, $data)) {
            $this->fail('gate_volume_litres', 'delivery_locked');
        }

        return $data;
    }

    private function isReferenced(Model $delivery): bool
    {
        return MccMilkManifest::query()->where('gate_delivery_id', $delivery->getKey())->exists()
            || MccMilkTestResult::query()->where('mcc_gate_delivery_id', $delivery->getKey())->exists()
            || MccCreditEvent::query()->where('mcc_gate_delivery_id', $delivery->getKey())->exists();
    }

    /** @param  array<string, mixed>  $data */
    private function changesIdentity(MccGateDelivery $delivery, array $data): bool
    {
        return (isset($data['source_account_id']) && $data['source_account_id'] !== $delivery->source_account_id)
            || (isset($data['source_type']) && $data['source_type'] !== $delivery->source_type->value)
            || (isset($data['gate_volume_litres']) && bccomp((string) $data['gate_volume_litres'], (string) $delivery->gate_volume_litres, 3) !== 0);
    }
}
