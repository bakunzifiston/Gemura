<?php

namespace App\Models;

use App\Models\Casts\PgEnumArray;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Table: public.farm_species_focus
 */
class FarmSpeciesFocus extends Pivot
{
    protected $table = 'farm_species_focus';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'farm_id',
        'species_id',
        'modes',
    ];

    protected function casts(): array
    {
        return [
            'modes' => PgEnumArray::class.':FarmProductionMode',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class, 'species_id', 'id');
    }
}
