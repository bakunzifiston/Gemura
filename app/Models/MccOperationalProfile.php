<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_operational_profiles
 */
class MccOperationalProfile extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'mcc_operational_profiles';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = null;

    protected $fillable = [
        'account_id',
        'expected_daily_deliveries',
        'daily_milk_volume_litres',
        'max_milk_one_day_litres',
        'tank_capacity_sufficiency',
        'insufficient_capacity_plan',
        'power_supply_sources',
        'generator_capacity_kva',
        'mobile_connectivity',
        'total_farmers_supplying',
        'new_farmers_last_3_months',
        'milk_transporters_count',
        'average_distance_km',
        'furthest_farm_km',
        'evening_milk_pattern',
        'own_milk_transport_type',
        'record_system',
        'avg_days_delivery_to_payment',
        'average_annual_revenue_rwf',
        'main_buyer_name',
        'formal_supply_agreement_details',
        'source_submission_id',
        'source_submission_code',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_daily_deliveries' => 'integer',
            'daily_milk_volume_litres' => 'decimal:3',
            'max_milk_one_day_litres' => 'decimal:3',
            'power_supply_sources' => 'array',
            'generator_capacity_kva' => 'decimal:2',
            'total_farmers_supplying' => 'integer',
            'new_farmers_last_3_months' => 'integer',
            'milk_transporters_count' => 'integer',
            'average_distance_km' => 'decimal:2',
            'furthest_farm_km' => 'decimal:2',
            'avg_days_delivery_to_payment' => 'integer',
            'average_annual_revenue_rwf' => 'decimal:2',
            'captured_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }
}
