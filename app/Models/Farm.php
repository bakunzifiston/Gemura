<?php

namespace App\Models;

use App\Enums\FarmStatus;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.farms
 */
class Farm extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'farms';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'account_id',
        'name',
        'code',
        'description',
        'location',
        'status',
        'created_by',
        'location_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => FarmStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function locationRel(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class, 'farm_id', 'id');
    }

    public function farmSpeciesFocus(): HasMany
    {
        return $this->hasMany(FarmSpeciesFocus::class, 'farm_id', 'id');
    }

    public function milkProductions(): HasMany
    {
        return $this->hasMany(MilkProduction::class, 'farm_id', 'id');
    }

    public function pigBatches(): HasMany
    {
        return $this->hasMany(PigBatch::class, 'farm_id', 'id');
    }

    public function pigFarrowings(): HasMany
    {
        return $this->hasMany(PigFarrowing::class, 'farm_id', 'id');
    }

    public function poultryFlocks(): HasMany
    {
        return $this->hasMany(PoultryFlock::class, 'farm_id', 'id');
    }
}
