<?php

namespace App\Models;

use App\Enums\PigBatchStatus;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.pig_batches
 */
class PigBatch extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'pig_batches';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'account_id',
        'farm_id',
        'breed_id',
        'name',
        'code',
        'started_at',
        'opening_head_count',
        'current_head_count',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'opening_head_count' => 'integer',
            'current_head_count' => 'integer',
            'status' => PigBatchStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class, 'breed_id', 'id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }

    public function pigBatchWeights(): HasMany
    {
        return $this->hasMany(PigBatchWeight::class, 'batch_id', 'id');
    }

    public function pigFarrowings(): HasMany
    {
        return $this->hasMany(PigFarrowing::class, 'pig_batch_id', 'id');
    }
}
