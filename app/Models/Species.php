<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.species
 */
class Species extends Model
{
    use HasUuids;

    protected $table = 'species';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'code',
        'name',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class, 'species_id', 'id');
    }

    public function breeds(): HasMany
    {
        return $this->hasMany(Breed::class, 'species_id', 'id');
    }

    public function farmSpeciesFocus(): HasMany
    {
        return $this->hasMany(FarmSpeciesFocus::class, 'species_id', 'id');
    }
}
