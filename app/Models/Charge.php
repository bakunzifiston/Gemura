<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.charges
 */
class Charge extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['customer_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'customer_account_id';
    }

    protected $table = 'charges';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'customer_account_id',
        'name',
        'description',
        'kind',
        'amount_type',
        'amount',
        'recurrence',
        'apply_to_all_suppliers',
        'effective_from',
        'effective_to',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'apply_to_all_suppliers' => 'boolean',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'customer_account_id', 'id');
    }

    public function chargeApplications(): HasMany
    {
        return $this->hasMany(ChargeApplication::class, 'charge_id', 'id');
    }

    public function chargeSuppliers(): HasMany
    {
        return $this->hasMany(ChargeSupplier::class, 'charge_id', 'id');
    }

    public function payrollDeductions(): HasMany
    {
        return $this->hasMany(PayrollDeduction::class, 'charge_id', 'id');
    }
}
