<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Account;
use App\Models\MccManifestLine;
use App\Models\MccMilkManifest;
use App\Services\Dairy\Counterparties;
use App\Services\Dairy\MccManifestLineService;
use App\Services\Farm\DefaultResourceService;

class MccManifestLineResource extends Resource
{
    public function model(): string
    {
        return MccManifestLine::class;
    }

    public function slug(): string
    {
        return 'manifest-lines';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function orderBy(): array
    {
        return ['container_id', 'asc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('manifest_id', 'manifest', MccMilkManifest::class, 'manifest_ref')->required()->immutable(),
            Field::relation('farmer_supplier_account_id', 'farmerSupplierAccount', Account::class)->required()->scopedBy(fn ($q) => Counterparties::scopeSuppliersOfMyMccs($q)),
            Field::text('container_id', 64),
            Field::decimal('declared_litres', 12, 3, 0.001, 1000000)->required(),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(MccManifestLineService::class);
    }
}
