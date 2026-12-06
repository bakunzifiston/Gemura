<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.loans
 */
class Loan extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['lender_account_id', 'borrower_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'lender_account_id';
    }

    protected $table = 'loans';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'lender_account_id',
        'borrower_type',
        'borrower_account_id',
        'borrower_name',
        'principal',
        'amount_repaid',
        'currency',
        'status',
        'disbursement_date',
        'due_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'amount_repaid' => 'decimal:2',
            'disbursement_date' => 'datetime',
            'due_date' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function borrowerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'borrower_account_id', 'id');
    }

    public function lenderAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'lender_account_id', 'id');
    }

    public function loanRepayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class, 'loan_id', 'id');
    }

    public function payrollDeductions(): HasMany
    {
        return $this->hasMany(PayrollDeduction::class, 'loan_id', 'id');
    }
}
