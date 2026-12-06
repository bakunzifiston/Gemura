<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_facility_snapshots
 */
class MccFacilitySnapshot extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'mcc_facility_snapshots';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = null;

    protected $fillable = [
        'account_id',
        'tank_used_litres',
        'tank_used_pct',
        'cooling_temperature_c',
        'power_status',
        'generator_status',
        'generator_fuel_pct',
        'observed_at',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'tank_used_litres' => 'decimal:3',
            'tank_used_pct' => 'decimal:2',
            'cooling_temperature_c' => 'decimal:2',
            'generator_fuel_pct' => 'decimal:2',
            'observed_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }
}
