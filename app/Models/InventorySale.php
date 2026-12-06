<?php

namespace App\Models;

use App\Enums\InventorySaleBuyerType;
use App\Enums\InventorySalePaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.inventory_sales
 */
class InventorySale extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\InventorySaleScope);
    }

    protected $table = 'inventory_sales';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'product_id',
        'order_id',
        'buyer_type',
        'buyer_account_id',
        'buyer_name',
        'buyer_phone',
        'quantity',
        'unit_price',
        'total_amount',
        'amount_paid',
        'payment_status',
        'sale_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'buyer_type' => InventorySaleBuyerType::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'payment_status' => InventorySalePaymentStatus::class,
            'sale_date' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function buyerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'buyer_account_id', 'id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id')->withoutGlobalScopes(); // reachable only through a visible parent
    }

    public function payrollDeductions(): HasMany
    {
        return $this->hasMany(PayrollDeduction::class, 'inventory_sale_id', 'id');
    }
}
