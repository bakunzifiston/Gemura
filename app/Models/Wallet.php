<?php

namespace App\Models;

use App\Enums\WalletStatus;
use App\Enums\WalletType;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.wallets
 */
class Wallet extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'wallets';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'account_id',
        'code',
        'type',
        'is_joint',
        'balance',
        'currency',
        'status',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'type' => WalletType::class,
            'is_joint' => 'boolean',
            'balance' => 'decimal:2',
            'status' => WalletStatus::class,
            'is_default' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }
}
