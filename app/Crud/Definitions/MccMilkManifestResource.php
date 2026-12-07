<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\MccMilkManifestStatus;
use App\Models\Account;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Services\Dairy\MccMilkManifestService;
use App\Services\Dairy\Tolerance;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccMilkManifestResource extends Resource
{
    public function model(): string
    {
        return MccMilkManifest::class;
    }

    public function slug(): string
    {
        return 'manifests';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function actions(): array
    {
        return ['create', 'edit', 'delete'];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    public function searchable(): array
    {
        return ['manifest_ref'];
    }

    public function fields(): array
    {
        return [
            Field::text('manifest_ref', 40)->hideOnForm(),
            Field::relation('gate_delivery_id', 'gateDelivery', MccGateDelivery::class, 'arrived_at')->required()->immutable(),
            Field::enum('status', MccMilkManifestStatus::class)->hideOnForm(),
            Field::relation('umucunda_supplier_account_id', 'umucundaSupplierAccount', Account::class)->hideOnForm(),
            Field::relation('mcc_account_id', 'mccAccount', Account::class)->hideOnForm()->hideOnIndex(),
            Field::json('route_metadata'),
            Field::json('gps_metadata'),
            Field::datetime('submitted_at')->hideOnForm()->hideOnIndex(),
            Field::datetime('accepted_at')->hideOnForm()->hideOnIndex(),
            Field::datetime('rejected_at')->hideOnForm()->hideOnIndex(),
            Field::text('rejection_reason', 500)->hideOnForm()->hideOnIndex(),
        ];
    }

    public function related(): array
    {
        return [[MccManifestLineResource::class, 'manifest_id', 50]];
    }

    public function title(Model $record): string
    {
        return $record->manifest_ref;
    }

    public function service(): DefaultResourceService
    {
        return app(MccMilkManifestService::class);
    }

    public function showPartial(): ?string
    {
        return 'dairy.manifest';
    }

    public function showData(Model $record): array
    {
        $declared = (string) $record->mccManifestLines()->sum('declared_litres');
        $gate = (string) $record->gateDelivery()->value('gate_volume_litres');

        $lines = $record->mccManifestLines()->count();
        $hint = match (true) {
            $lines === 0 => 'no_lines',
            bccomp($declared, Tolerance::ceiling($gate), 3) > 0 => 'over_gate',
            bccomp($declared, $gate, 3) < 0 => 'under_gate',
            default => 'in_tolerance',
        };

        return ['declared' => $declared, 'gate' => $gate, 'variance' => bcsub($declared, $gate, 3), 'lines' => $lines, 'hint' => $hint];
    }
}
