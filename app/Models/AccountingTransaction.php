<?php

namespace App\Models;

use App\Models\Casts\PgTextArray;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.accounting_transactions
 */
class AccountingTransaction extends Model
{
    use BelongsToAccount;
    use HasUuids;

    /** How a recovered transaction's owner was established: confirmed from another record... */
    public const OWNERSHIP_CONFIRMED = ['sale_record', 'payroll_record', 'loan_record', 'inventory_record'];

    /** ...or only inferred from the user who created it (never to be presented as verified). NULL = recorded by this application for the account. */
    public const OWNERSHIP_INFERRED = ['creator_sole_account', 'creator_default'];

    protected $table = 'accounting_transactions';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'account_id',
        'transaction_date',
        'reference_number',
        'description',
        'total_amount',
        'created_by',
        'dairy_share_pct',
        'cost_tags',
        'farm_id',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'created_at' => 'datetime',
            'dairy_share_pct' => 'decimal:2',
            'cost_tags' => PgTextArray::class,
        ];
    }

    public function accountingTransactionEntries(): HasMany
    {
        return $this->hasMany(AccountingTransactionEntry::class, 'transaction_id', 'id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AccountingTransactionEntry::class, 'transaction_id', 'id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }
}
