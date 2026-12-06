<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.pig_batch_weights
 */
class PigBatchWeight extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'batch';
    }

    protected $table = 'pig_batch_weights';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'batch_id',
        'weighed_date',
        'avg_weight_kg',
        'min_weight_kg',
        'max_weight_kg',
        'animals_weighed',
        'weight_band',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'weighed_date' => 'date',
            'avg_weight_kg' => 'decimal:2',
            'min_weight_kg' => 'decimal:2',
            'max_weight_kg' => 'decimal:2',
            'animals_weighed' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PigBatch::class, 'batch_id', 'id');
    }
}
