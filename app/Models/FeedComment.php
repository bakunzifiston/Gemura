<?php

namespace App\Models;

use App\Enums\FeedPostStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.feed_comments
 */
class FeedComment extends Model
{
    use HasUuids;

    protected $table = 'feed_comments';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'post_id',
        'user_id',
        'content',
        'likes_count',
        'parent_comment_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'likes_count' => 'integer',
            'status' => FeedPostStatus::class,
        ];
    }

    public function parentComment(): BelongsTo
    {
        return $this->belongsTo(FeedComment::class, 'parent_comment_id', 'id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'post_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function feedComments(): HasMany
    {
        return $this->hasMany(FeedComment::class, 'parent_comment_id', 'id');
    }
}
