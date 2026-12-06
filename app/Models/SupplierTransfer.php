<?php

namespace App\Models;

use App\Enums\SupplierTransferStatus;
use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.supplier_transfers
 */
class SupplierTransfer extends Model
{
    use BelongsToParties;
    use HasUuids;

    /** @return list<string> */
    public static function accountColumns(): array
    {
        return ['mcc_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'mcc_account_id';
    }

    protected $table = 'supplier_transfers';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'supplier_user_id',
        'mcc_account_id',
        'own_liters',
        'external_liters',
        'total_liters',
        'status',
        'rejection_reason',
        'accepted_liters',
        'rejected_liters',
        'milk_sale_id',
        'notes',
        'supplier_notes',
        'submitted_at',
        'processed_at',
        'processed_by',
    ];

    protected function casts(): array
    {
        return [
            'own_liters' => 'decimal:2',
            'external_liters' => 'decimal:2',
            'total_liters' => 'decimal:2',
            'status' => SupplierTransferStatus::class,
            'accepted_liters' => 'decimal:2',
            'rejected_liters' => 'decimal:2',
            'submitted_at' => 'datetime',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function mccAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'mcc_account_id', 'id');
    }

    public function milkSale(): BelongsTo
    {
        return $this->belongsTo(MilkSale::class, 'milk_sale_id', 'id');
    }

    public function supplierUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_user_id', 'id');
    }
}
