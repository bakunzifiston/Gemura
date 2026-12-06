<?php

namespace App\Models;

use App\Enums\MccDeliverySourceType;
use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.mcc_gate_deliveries
 */
class MccGateDelivery extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['mcc_account_id', 'source_account_id'];
    }

    public static function ownerColumn(): ?string
    {
        return 'mcc_account_id';
    }

    protected $table = 'mcc_gate_deliveries';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'mcc_account_id',
        'source_type',
        'source_account_id',
        'gate_volume_litres',
        'arrived_at',
        'recorded_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'source_type' => MccDeliverySourceType::class,
            'gate_volume_litres' => 'decimal:3',
            'arrived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function mccAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'mcc_account_id', 'id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'id');
    }

    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_account_id', 'id');
    }

    public function mccCreditEvents(): HasMany
    {
        return $this->hasMany(MccCreditEvent::class, 'mcc_gate_delivery_id', 'id');
    }

    public function mccMilkManifests(): HasMany
    {
        return $this->hasMany(MccMilkManifest::class, 'gate_delivery_id', 'id');
    }

    public function mccMilkTestResults(): HasMany
    {
        return $this->hasMany(MccMilkTestResult::class, 'mcc_gate_delivery_id', 'id');
    }

    public function milkSales(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'mcc_gate_delivery_id', 'id');
    }
}
