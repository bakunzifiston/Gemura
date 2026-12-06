<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.breeds
 */
class Breed extends Model
{
    use HasUuids;

    protected $table = 'breeds';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'name',
        'code',
        'description',
        'species_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class, 'species_id', 'id');
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class, 'breed_id', 'id');
    }

    public function pigBatches(): HasMany
    {
        return $this->hasMany(PigBatch::class, 'breed_id', 'id');
    }

    public function poultryFlocks(): HasMany
    {
        return $this->hasMany(PoultryFlock::class, 'breed_id', 'id');
    }
}
