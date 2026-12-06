<?php

namespace App\Models;

use App\Enums\InteractionType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.feed_interactions
 */
class FeedInteraction extends Model
{
    use HasUuids;

    protected $table = 'feed_interactions';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'legacy_id',
        'user_id',
        'post_id',
        'story_id',
        'interaction_type',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'interaction_type' => InteractionType::class,
            'created_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'post_id', 'id');
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(FeedStory::class, 'story_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
