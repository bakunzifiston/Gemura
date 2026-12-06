<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.locations
 */
class Location extends Model
{
    use HasUuids;

    protected $table = 'locations';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'location_type',
        'parent_id',
    ];

    protected function casts(): array
    {
        return [
            'location_type' => LocationType::class,
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id', 'id');
    }

    public function accountsByOperationalDistrict(): HasMany
    {
        return $this->hasMany(Account::class, 'operational_district_id', 'id');
    }

    public function accountsByOperationalLocation(): HasMany
    {
        return $this->hasMany(Account::class, 'operational_location_id', 'id');
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, 'location_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id', 'id');
    }

    public function regionalSupervisorDistricts(): HasMany
    {
        return $this->hasMany(RegionalSupervisorDistrict::class, 'district_location_id', 'id');
    }
}
