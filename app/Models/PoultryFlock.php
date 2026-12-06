<?php

namespace App\Models;

use App\Enums\PoultryFlockStatus;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.poultry_flocks
 */
class PoultryFlock extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'poultry_flocks';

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
            'status' => PoultryFlockStatus::class,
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

    public function flockDailyRecords(): HasMany
    {
        return $this->hasMany(FlockDailyRecord::class, 'flock_id', 'id');
    }

    public function flockMovements(): HasMany
    {
        return $this->hasMany(FlockMovement::class, 'flock_id', 'id');
    }
}
