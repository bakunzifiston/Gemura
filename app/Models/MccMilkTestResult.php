<?php

namespace App\Models;

use App\Enums\MccMilkTestOutcome;
use App\Enums\MccSourceResolutionStatus;
use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.mcc_milk_test_results
 */
class MccMilkTestResult extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'mccGateDelivery';
    }

    protected $table = 'mcc_milk_test_results';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'mcc_gate_delivery_id',
        'manifest_line_id',
        'outcome',
        'rejection_cause',
        'source_resolution_status',
        'detail',
        'tested_by_user_id',
        'tested_at',
    ];

    protected function casts(): array
    {
        return [
            'outcome' => MccMilkTestOutcome::class,
            'source_resolution_status' => MccSourceResolutionStatus::class,
            'detail' => 'array',
            'tested_at' => 'datetime',
        ];
    }

    public function manifestLine(): BelongsTo
    {
        return $this->belongsTo(MccManifestLine::class, 'manifest_line_id', 'id');
    }

    public function mccGateDelivery(): BelongsTo
    {
        return $this->belongsTo(MccGateDelivery::class, 'mcc_gate_delivery_id', 'id');
    }

    public function testedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by_user_id', 'id');
    }

    public function mccCreditEvents(): HasMany
    {
        return $this->hasMany(MccCreditEvent::class, 'mcc_milk_test_result_id', 'id');
    }
}
