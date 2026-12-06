<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.flock_daily_records
 */
class FlockDailyRecord extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'flock';
    }

    protected $table = 'flock_daily_records';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'flock_id',
        'record_date',
        'eggs_collected',
        'mortality_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'eggs_collected' => 'integer',
            'mortality_count' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function flock(): BelongsTo
    {
        return $this->belongsTo(PoultryFlock::class, 'flock_id', 'id');
    }
}
