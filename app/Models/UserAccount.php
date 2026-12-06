<?php

namespace App\Models;

use App\Enums\UserAccountStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.user_accounts
 */
class UserAccount extends Model
{
    use HasUuids;

    protected $table = 'user_accounts';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'user_id',
        'account_id',
        'role',
        'permissions',
        'status',
        'created_by',
        'updated_by',
        'platform_role_id',
        'linked_umucunda_supplier_account_id',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'permissions' => 'array',
            'status' => UserAccountStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function linkedUmucundaSupplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'linked_umucunda_supplier_account_id', 'id');
    }

    public function platformRole(): BelongsTo
    {
        return $this->belongsTo(PlatformRole::class, 'platform_role_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
