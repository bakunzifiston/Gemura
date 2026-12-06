<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.payroll_periods
 */
class PayrollPeriod extends Model
{
    use HasUuids;

    protected $table = 'payroll_periods';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'period_name',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function payrollRuns(): HasMany
    {
        return $this->hasMany(PayrollRun::class, 'period_id', 'id');
    }
}
