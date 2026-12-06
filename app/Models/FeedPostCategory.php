<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.feed_post_categories
 */
class FeedPostCategory extends Model
{
    use HasUuids;

    protected $table = 'feed_post_categories';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'post_id',
        'category_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'post_id', 'id');
    }
}
