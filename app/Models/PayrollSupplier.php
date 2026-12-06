<?php

namespace App\Models;

use App\Models\Scopes\SupplierOfActiveAccountScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.payroll_suppliers
 */
class PayrollSupplier extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        static::addGlobalScope(new SupplierOfActiveAccountScope);
    }

    protected $table = 'payroll_suppliers';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'supplier_account_id',
        'payment_terms_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'payment_terms_days' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function supplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'supplier_account_id', 'id');
    }

    public function payrollPayslips(): HasMany
    {
        return $this->hasMany(PayrollPayslip::class, 'payroll_supplier_id', 'id');
    }
}
