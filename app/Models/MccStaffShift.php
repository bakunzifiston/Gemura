<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_staff_shifts
 */
class MccStaffShift extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['mcc_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'mcc_account_id';
    }

    protected $table = 'mcc_staff_shifts';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'mcc_account_id',
        'user_id',
        'started_at',
        'ended_at',
        'role_label_snapshot',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function mccAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'mcc_account_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
