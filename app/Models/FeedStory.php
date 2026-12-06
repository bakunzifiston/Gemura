<?php

namespace App\Models;

use App\Enums\FeedStoryStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.feed_stories
 */
class FeedStory extends Model
{
    use HasUuids;

    protected $table = 'feed_stories';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'user_id',
        'media_url',
        'content',
        'expires_at',
        'views_count',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'expires_at' => 'datetime',
            'views_count' => 'integer',
            'status' => FeedStoryStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function feedInteractions(): HasMany
    {
        return $this->hasMany(FeedInteraction::class, 'story_id', 'id');
    }
}
