<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\Charge;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\ChargeService;
use Illuminate\Database\Eloquent\Model;

class ChargeResource extends Resource
{
    public function model(): string
    {
        return Charge::class;
    }

    public function slug(): string
    {
        return 'charges';
    }

    public function module(): string
    {
        return 'payroll';
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    public function searchable(): array
    {
        return ['name', 'description'];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required(),
            Field::choice('kind', ['one_time', 'recurring'])->required(),
            Field::choice('recurrence', ['per_payroll', 'monthly']),
            Field::choice('amount_type', ['fixed', 'percentage'])->required(),
            Field::decimal('amount', 10, 2, 0.01, 99999999.99)->required(),
            Field::boolean('apply_to_all_suppliers')->default(true),
            Field::datetime('effective_from'),
            Field::datetime('effective_to'),
            Field::boolean('is_active')->default(true),
            Field::textarea('description'),
        ];
    }

    public function related(): array
    {
        return [
            [ChargeSupplierResource::class, 'charge_id', 50],
            [ChargeApplicationResource::class, 'charge_id', 20],
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function service(): DefaultResourceService
    {
        return app(ChargeService::class);
    }
}
