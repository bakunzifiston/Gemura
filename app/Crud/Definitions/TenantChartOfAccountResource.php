<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Model;

/** Account view: the chart is shared by all accounts and read-only for them. */
class TenantChartOfAccountResource extends Resource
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
        return 'accounting';
    }

    public function actions(): array
    {
        return [];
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
            Field::text('code', 30),
            Field::text('name'),
            Field::choice('account_type', config('finance.account_types')),
            Field::relation('parent_id', 'parent', ChartOfAccount::class, 'name'),
            Field::boolean('is_active'),
        ];
    }

    public function title(Model $record): string
    {
        return $record->code.' · '.$record->name;
    }
}
