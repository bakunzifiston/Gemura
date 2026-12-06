<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_credit_events
 */
class MccCreditEvent extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['mcc_account_id', 'farmer_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'mcc_account_id';
    }

    protected $table = 'mcc_credit_events';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'farmer_account_id',
        'mcc_account_id',
        'mcc_gate_delivery_id',
        'mcc_milk_manifest_id',
        'mcc_milk_test_result_id',
        'volume_credited_litres',
    ];

    protected function casts(): array
    {
        return [
            'volume_credited_litres' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    public function farmerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'farmer_account_id', 'id');
    }

    public function mccAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'mcc_account_id', 'id');
    }

    public function mccGateDelivery(): BelongsTo
    {
        return $this->belongsTo(MccGateDelivery::class, 'mcc_gate_delivery_id', 'id');
    }

    public function mccMilkManifest(): BelongsTo
    {
        return $this->belongsTo(MccMilkManifest::class, 'mcc_milk_manifest_id', 'id');
    }

    public function mccMilkTestResult(): BelongsTo
    {
        return $this->belongsTo(MccMilkTestResult::class, 'mcc_milk_test_result_id', 'id');
    }
}
