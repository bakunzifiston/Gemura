<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\PayrollPeriod;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\CatalogService;
use Illuminate\Database\Eloquent\Model;

class PayrollPeriodResource extends Resource
{
    public function model(): string
    {
        return PayrollPeriod::class;
    }

    public function slug(): string
    {
        return 'payroll-periods';
    }

    public function module(): string
    {
        return 'platform.chart_of_accounts';
    }

    public function platformPermission(): string
    {
        return 'platform.chart_of_accounts.manage';
    }

    public function scope(): string
    {
        return 'platform';
    }

    public function orderBy(): array
    {
        return ['start_date', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::text('period_name')->required(),
            Field::datetime('start_date')->required(),
            Field::datetime('end_date')->required(),
            Field::choice('status', ['draft', 'open', 'closed'])->required()->default('draft'),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['period_name'][] = $this->uniqueIgnoringCase('period_name', $record);

        return $rules;
    }

    public function service(): DefaultResourceService
    {
        return app(CatalogService::class);
    }
}
