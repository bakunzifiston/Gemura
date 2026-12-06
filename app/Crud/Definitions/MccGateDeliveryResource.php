<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\MccDeliverySourceType;
use App\Models\Account;
use App\Models\MccGateDelivery;
use App\Models\User;
use App\Services\Dairy\Counterparties;
use App\Services\Dairy\MccGateDeliveryService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccGateDeliveryResource extends Resource
{
    public function model(): string
    {
        return MccGateDelivery::class;
    }

    public function slug(): string
    {
        return 'gate-deliveries';
    }

    public function module(): string
    {
        return 'collections';
    }

    public function actions(): array
    {
        // A delivery is evidence: it is corrected while nothing depends on it, never deleted.
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['arrived_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('arrived_at')->required()->default(now()),
            Field::relation('source_account_id', 'sourceAccount', Account::class)->required()->scopedBy(fn ($q) => Counterparties::scopeSuppliers($q)),
            Field::enum('source_type', MccDeliverySourceType::class)->required(),
            Field::decimal('gate_volume_litres', 12, 3, 0.001, 1000000)->required(),
            Field::relation('mcc_account_id', 'mccAccount', Account::class)->hideOnForm(),
            Field::relation('recorded_by_user_id', 'recordedByUser', User::class)->hideOnForm()->hideOnIndex(),
            Field::textarea('notes'),
        ];
    }

    public function related(): array
    {
        return [
            [MccMilkManifestResource::class, 'gate_delivery_id', 5],
            [MccMilkTestResultResource::class, 'mcc_gate_delivery_id', 10],
            [MccCreditEventResource::class, 'mcc_gate_delivery_id', 10],
        ];
    }

    public function title(Model $record): string
    {
        return ($record->arrived_at?->format('Y-m-d H:i') ?? '').' · '.($record->sourceAccount?->name ?? '—');
    }

    public function service(): DefaultResourceService
    {
        return app(MccGateDeliveryService::class);
    }

    public function showPartial(): ?string
    {
        return 'dairy.delivery';
    }

    public function showData(Model $record): array
    {
        return ['credited' => $record->mccCreditEvents()->exists()];
    }
}
