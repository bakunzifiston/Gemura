<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Enums\MccMilkManifestStatus;
use App\Models\MccManifestLine;
use App\Models\MccMilkManifest;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MccManifestLineService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        DB::table('mcc_milk_manifests')->where('id', $this->value($model, $data, 'manifest_id'))->lockForUpdate()->first();
        $manifest = MccMilkManifest::query()->with('gateDelivery')->findOrFail($this->value($model, $data, 'manifest_id'));

        if ($manifest->mcc_account_id !== $active && $manifest->umucunda_supplier_account_id !== $active) {
            $this->fail('manifest_id', 'not_a_party');
        }

        if ($manifest->status !== MccMilkManifestStatus::Draft) {
            $this->fail('manifest_id', 'manifest_locked');
        }

        $farmer = $this->value($model, $data, 'farmer_supplier_account_id');

        if (! in_array($farmer, Counterparties::suppliersOf($manifest->mcc_account_id), true)) {
            $this->fail('farmer_supplier_account_id', 'no_relationship');
        }

        $container = $this->value($model, $data, 'container_id');

        if (filled($container) && MccManifestLine::query()->where('manifest_id', $manifest->getKey())->where('container_id', $container)
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
            $this->fail('container_id', 'duplicate_record');
        }

        $others = (string) MccManifestLine::query()->where('manifest_id', $manifest->getKey())
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->sum('declared_litres');
        $total = bcadd($others, (string) $this->value($model, $data, 'declared_litres'), 3);

        if (bccomp($total, Tolerance::ceiling((string) $manifest->gateDelivery->gate_volume_litres), 3) > 0) {
            $this->fail('declared_litres', 'declared_exceeds_gate');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        $model->loadMissing('manifest');

        return $model->manifest?->status === MccMilkManifestStatus::Draft ? [] : ['manifest_not_draft'];
    }
}
