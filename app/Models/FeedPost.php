<?php

namespace App\Models;

use App\Enums\FeedPostStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.feed_posts
 */
class FeedPost extends Model
{
    use HasUuids;

    protected $table = 'feed_posts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'user_id',
        'content',
        'media_url',
        'hashtags',
        'location',
        'likes_count',
        'shares_count',
        'bookmarks_count',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'likes_count' => 'integer',
            'shares_count' => 'integer',
            'bookmarks_count' => 'integer',
            'status' => FeedPostStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function feedComments(): HasMany
    {
        return $this->hasMany(FeedComment::class, 'post_id', 'id');
    }

    public function feedInteractions(): HasMany
    {
        return $this->hasMany(FeedInteraction::class, 'post_id', 'id');
    }

    public function feedPostCategories(): HasMany
    {
        return $this->hasMany(FeedPostCategory::class, 'post_id', 'id');
    }

    public function userBookmarks(): HasMany
    {
        return $this->hasMany(UserBookmark::class, 'post_id', 'id');
    }
}
