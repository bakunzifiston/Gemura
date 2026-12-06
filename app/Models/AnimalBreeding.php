<?php

namespace App\Models;

use App\Enums\BreedingMethod;
use App\Enums\BreedingOutcome;
use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.animal_breeding
 */
class AnimalBreeding extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'animal';
    }

    protected $table = 'animal_breeding';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'animal_id',
        'breeding_date',
        'method',
        'bull_animal_id',
        'bull_name',
        'semen_code',
        'expected_calving_date',
        'outcome',
        'notes',
        'created_by',
        'heat_date',
    ];

    protected function casts(): array
    {
        return [
            'breeding_date' => 'date',
            'method' => BreedingMethod::class,
            'expected_calving_date' => 'date',
            'outcome' => BreedingOutcome::class,
            'created_at' => 'datetime',
            'heat_date' => 'date',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id', 'id');
    }

    public function bullAnimal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'bull_animal_id', 'id');
    }
}
