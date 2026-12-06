<?php

namespace App\Models;

use App\Enums\HealthEventType;
use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.animal_health
 */
class AnimalHealth extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'animal';
    }

    protected $table = 'animal_health';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'animal_id',
        'event_type',
        'event_date',
        'description',
        'diagnosis',
        'treatment',
        'medicine_name',
        'dosage',
        'administered_by',
        'next_due_date',
        'cost',
        'notes',
        'created_by',
        'vet_first_name',
        'vet_last_name',
        'vet_phone',
        'vet_user_id',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => HealthEventType::class,
            'event_date' => 'datetime',
            'next_due_date' => 'datetime',
            'cost' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id', 'id');
    }

    public function vetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vet_user_id', 'id');
    }
}
