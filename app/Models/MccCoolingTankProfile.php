<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.mcc_cooling_tank_profiles
 */
class MccCoolingTankProfile extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'mcc_cooling_tank_profiles';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'account_id',
        'tank_number',
        'capacity_litres',
        'year_or_age',
        'condition',
    ];

    protected function casts(): array
    {
        return [
            'capacity_litres' => 'decimal:3',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }
}
