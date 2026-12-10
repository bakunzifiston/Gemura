<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\ChartOfAccount;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\ChartOfAccountService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Platform view: the shared chart of accounts is created and edited here. */
class PlatformChartOfAccountResource extends Resource
{
    public function model(): string
    {
        return ChartOfAccount::class;
    }

    public function slug(): string
    {
        return 'chart-of-accounts';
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
        return ['code', 'asc'];
    }

    public function searchable(): array
    {
        return ['code', 'name'];
    }

    public function fields(): array
    {
        return [
            Field::text('code', 30)->required(),
            Field::text('name')->required(),
            Field::choice('account_type', config('finance.account_types'))->required(),
            Field::relation('parent_id', 'parent', ChartOfAccount::class, 'name'),
            Field::boolean('is_active')->default(true),
        ];
    }

    public function rules(?Model $record = null): array
    {
        $rules = parent::rules($record);
        $rules['code'][] = Rule::unique('chart_of_accounts', 'code')->ignore($record?->getKey());
        $rules['code'][] = $this->uniqueIgnoringCase('code', $record);

        return $rules;
    }

    public function title(Model $record): string
    {
        return $record->code.' · '.$record->name;
    }

    public function service(): DefaultResourceService
    {
        return app(ChartOfAccountService::class);
    }
}
