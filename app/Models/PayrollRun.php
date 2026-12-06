<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.payroll_runs
 */
class PayrollRun extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'payroll_runs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'period_id',
        'run_date',
        'total_amount',
        'status',
        'created_by',
        'period_start',
        'period_end',
        'payment_terms_days',
        'run_name',
        'account_id',
    ];

    protected function casts(): array
    {
        return [
            'run_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'payment_terms_days' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id', 'id');
    }

    public function payrollPayslips(): HasMany
    {
        return $this->hasMany(PayrollPayslip::class, 'run_id', 'id');
    }
}
