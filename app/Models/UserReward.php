<?php

namespace App\Models;

use App\Models\Scopes\OwnedByUserScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.user_rewards
 */
class UserReward extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        static::addGlobalScope(new OwnedByUserScope);
    }

    protected $table = 'user_rewards';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'user_id',
        'reward_type',
        'amount',
        'points',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'amount' => 'decimal:2',
            'points' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
