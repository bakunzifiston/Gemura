<?php

namespace App\Models;

use App\Enums\AnimalGender;
use App\Enums\CalvingOutcome;
use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.animal_calving
 */
class AnimalCalving extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'mother';
    }

    protected $table = 'animal_calving';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'mother_id',
        'calving_date',
        'calf_id',
        'outcome',
        'gender',
        'weight_kg',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'calving_date' => 'date',
            'outcome' => CalvingOutcome::class,
            'gender' => AnimalGender::class,
            'weight_kg' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function calf(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'calf_id', 'id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'mother_id', 'id');
    }
}
