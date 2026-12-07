<?php

namespace App\Models;

use App\Enums\MilkSaleStatus;
use App\Models\Concerns\BelongsToParties;
use App\Services\Finance\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.milk_sales
 */
class MilkSale extends Model
{
    /** SQL expression of a sale's total (same rule as lineTotal()): quantity x price rounded half-up to 2 decimals. */
    public const TOTAL_SQL = 'round(milk_sales.quantity * milk_sales.unit_price, 2)';

    /** The total of a sale: quantity x unit price, rounded half-up to two decimals. Every screen, payment and payroll uses this. */
    public static function lineTotal(string|float $quantity, string|float $unitPrice): string
    {
        return Money::round(bcmul((string) $quantity, (string) $unitPrice, 4));
    }

    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['supplier_account_id', 'customer_account_id'];
    }

    protected $table = 'milk_sales';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'supplier_account_id',
        'customer_account_id',
        'quantity',
        'unit_price',
        'status',
        'sale_at',
        'notes',
        'recorded_by',
        'created_by',
        'updated_by',
        'amount_paid',
        'payment_status',
        'payment_history',
        'animal_id',
        'milk_production_id',
        'mcc_gate_delivery_id',
        'mcc_manifest_line_id',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'status' => MilkSaleStatus::class,
            'sale_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'amount_paid' => 'decimal:2',
            'payment_history' => 'array',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id', 'id');
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'customer_account_id', 'id');
    }

    public function mccGateDelivery(): BelongsTo
    {
        return $this->belongsTo(MccGateDelivery::class, 'mcc_gate_delivery_id', 'id');
    }

    public function mccManifestLine(): BelongsTo
    {
        return $this->belongsTo(MccManifestLine::class, 'mcc_manifest_line_id', 'id');
    }

    public function milkProduction(): BelongsTo
    {
        return $this->belongsTo(MilkProduction::class, 'milk_production_id', 'id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by', 'id');
    }

    public function supplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'supplier_account_id', 'id');
    }

    public function supplierTransfers(): HasMany
    {
        return $this->hasMany(SupplierTransfer::class, 'milk_sale_id', 'id');
    }
}
