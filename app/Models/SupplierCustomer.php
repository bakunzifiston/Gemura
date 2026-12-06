<?php

namespace App\Models;

use App\Enums\RelationshipStatus;
use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.suppliers_customers
 */
class SupplierCustomer extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['supplier_account_id', 'customer_account_id'];
    }

    protected $table = 'suppliers_customers';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'supplier_account_id',
        'customer_account_id',
        'price_per_liter',
        'average_supply_quantity',
        'relationship_status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'price_per_liter' => 'decimal:2',
            'average_supply_quantity' => 'decimal:2',
            'relationship_status' => RelationshipStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'customer_account_id', 'id');
    }

    public function supplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'supplier_account_id', 'id');
    }
}
