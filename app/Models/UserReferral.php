<?php

namespace App\Models;

use App\Models\Scopes\OwnedByUserScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.user_referrals
 */
class UserReferral extends Model
{
    use HasUuids;

    /** @return list<string> */
    public static function userColumns(): array
    {
        return ['referrer_id', 'referred_id'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new OwnedByUserScope);
    }

    protected $table = 'user_referrals';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'referrer_id',
        'referred_id',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id', 'id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id', 'id');
    }
}
