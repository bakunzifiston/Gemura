<?php

namespace App\Models;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Scopes\OwnedByUserScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.notifications
 */
class Notification extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        static::addGlobalScope(new OwnedByUserScope);
    }

    protected $table = 'notifications';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'user_id',
        'title',
        'message',
        'type',
        'status',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'type' => NotificationType::class,
            'status' => NotificationStatus::class,
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
