<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;

class MccCreditEventResource extends Resource
{
    public function model(): string
    {
        return MccCreditEvent::class;
    }

    public function slug(): string
    {
        return 'credit-events';
    }

    public function module(): string
    {
        return 'collections';
    }

    public function actions(): array
    {
        // Credit events are created only by crediting a delivery and are never edited or deleted.
        return [];
    }

    public function fields(): array
    {
        return [
            Field::datetime('created_at'),
            Field::relation('farmer_account_id', 'farmerAccount', Account::class),
            Field::decimal('volume_credited_litres', 12, 3),
            Field::relation('mcc_account_id', 'mccAccount', Account::class)->hideOnIndex(),
            Field::relation('mcc_gate_delivery_id', 'mccGateDelivery', MccGateDelivery::class, 'arrived_at')->hideOnIndex(),
            Field::relation('mcc_milk_manifest_id', 'mccMilkManifest', MccMilkManifest::class, 'manifest_ref')->hideOnIndex(),
            Field::relation('mcc_milk_test_result_id', 'mccMilkTestResult', MccMilkTestResult::class, 'tested_at')->hideOnIndex(),
        ];
    }
}
