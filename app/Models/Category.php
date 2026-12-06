<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.categories
 */
class Category extends Model
{
    use HasUuids;

    protected $table = 'categories';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function feedPostCategories(): HasMany
    {
        return $this->hasMany(FeedPostCategory::class, 'category_id', 'id');
    }

    public function productCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'category_id', 'id');
    }
}
