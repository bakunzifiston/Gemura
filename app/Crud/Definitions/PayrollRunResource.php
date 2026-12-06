<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use Illuminate\Database\Eloquent\Model;

/** Payroll runs are generated (see PayrollRunController), then only read. */
class PayrollRunResource extends Resource
{
    public function model(): string
    {
        return PayrollRun::class;
    }

    public function slug(): string
    {
        return 'payroll-runs';
    }

    public function module(): string
    {
        return 'payroll';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['run_date', 'desc'];
    }

    public function createLink(): ?array
    {
        return ['route' => 'payroll-runs.generate', 'ability' => 'create'];
    }

    public function fields(): array
    {
        return [
            Field::text('run_name'),
            Field::datetime('run_date'),
            Field::datetime('period_start'),
            Field::datetime('period_end'),
            Field::integer('payment_terms_days'),
            Field::decimal('total_amount', 15, 2),
            Field::choice('status', ['completed']),
            Field::relation('period_id', 'period', PayrollPeriod::class, 'period_name')->hideOnIndex(),
        ];
    }

    public function related(): array
    {
        return [[PayrollPayslipResource::class, 'run_id', 100]];
    }

    public function title(Model $record): string
    {
        return $record->run_name ?: $record->run_date?->format('Y-m-d');
    }
}
