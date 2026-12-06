<?php

namespace App\Models;

use App\Enums\MccMilkManifestStatus;
use App\Models\Concerns\BelongsToParties;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.mcc_milk_manifests
 */
class MccMilkManifest extends Model
{
    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['mcc_account_id', 'umucunda_supplier_account_id'];
    }

    protected $table = 'mcc_milk_manifests';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'gate_delivery_id',
        'mcc_account_id',
        'umucunda_supplier_account_id',
        'manifest_ref',
        'status',
        'route_metadata',
        'gps_metadata',
        'submitted_at',
        'accepted_at',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => MccMilkManifestStatus::class,
            'route_metadata' => 'array',
            'gps_metadata' => 'array',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function gateDelivery(): BelongsTo
    {
        return $this->belongsTo(MccGateDelivery::class, 'gate_delivery_id', 'id');
    }

    public function mccAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'mcc_account_id', 'id');
    }

    public function umucundaSupplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'umucunda_supplier_account_id', 'id');
    }

    public function mccCreditEvents(): HasMany
    {
        return $this->hasMany(MccCreditEvent::class, 'mcc_milk_manifest_id', 'id');
    }

    public function mccManifestLines(): HasMany
    {
        return $this->hasMany(MccManifestLine::class, 'manifest_id', 'id');
    }
}
