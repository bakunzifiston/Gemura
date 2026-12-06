<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.supplier_milk_onboardings
 */
class SupplierMilkOnboarding extends Model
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

    protected $table = 'supplier_milk_onboardings';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'payload',
        'mcc_account_id',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
