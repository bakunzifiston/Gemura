<?php

namespace App\Models;

use App\Enums\FlockMovementType;
use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.flock_movements
 */
class FlockMovement extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'flock';
    }

    protected $table = 'flock_movements';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'flock_id',
        'movement_date',
        'type',
        'quantity',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'type' => FlockMovementType::class,
            'quantity' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function flock(): BelongsTo
    {
        return $this->belongsTo(PoultryFlock::class, 'flock_id', 'id');
    }
}
