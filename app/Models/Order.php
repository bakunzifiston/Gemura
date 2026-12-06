<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.orders
 */
class Order extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['account_id', 'seller_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'account_id';
    }

    protected $table = 'orders';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'customer_id',
        'seller_id',
        'account_id',
        'total_amount',
        'status',
        'shipping_address',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'total_amount' => 'decimal:2',
            'status' => OrderStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'seller_id', 'id');
    }

    public function inventorySales(): HasMany
    {
        return $this->hasMany(InventorySale::class, 'order_id', 'id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }
}
