<?php

namespace App\Models;

use App\Models\Scopes\PayslipScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.payroll_payslips
 */
class PayrollPayslip extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        static::addGlobalScope(new PayslipScope);
    }

    protected $table = 'payroll_payslips';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'run_id',
        'total_deductions',
        'status',
        'supplier_account_id',
        'gross_amount',
        'net_amount',
        'milk_sales_count',
        'period_start',
        'period_end',
        'payroll_supplier_id',
        'payment_date',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'total_deductions' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'gross_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'milk_sales_count' => 'integer',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'payment_date' => 'datetime',
        ];
    }

    public function payrollSupplier(): BelongsTo
    {
        return $this->belongsTo(PayrollSupplier::class, 'payroll_supplier_id', 'id');
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'run_id', 'id');
    }

    public function supplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'supplier_account_id', 'id');
    }

    public function chargeApplications(): HasMany
    {
        return $this->hasMany(ChargeApplication::class, 'payslip_id', 'id');
    }

    public function payrollDeductions(): HasMany
    {
        return $this->hasMany(PayrollDeduction::class, 'payslip_id', 'id');
    }
}
