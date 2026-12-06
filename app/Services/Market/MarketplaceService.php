<?php

namespace App\Services\Market;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * The deliberate cross-account read: listed, active products of any seller, with a fixed list of
 * public columns. Seller stock figures, cost data and everything else stay private.
 */
class MarketplaceService
{
    public const PUBLIC_COLUMNS = ['products.id', 'products.name', 'products.description', 'products.price', 'products.account_id', 'products.stock_quantity'];

    public function search(?string $term, ?string $categoryId, string $sort): LengthAwarePaginator
    {
        $query = $this->listed()->select(self::PUBLIC_COLUMNS)
            ->selectRaw('(select name from accounts a where a.id = products.account_id) as seller_name')
            ->selectRaw('(select id from product_images i where i.product_id = products.id order by i.is_primary desc, i.sort_order asc, i.created_at asc limit 1) as image_id');

        if (filled($term)) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
            $query->where(fn ($q) => $q->where('products.name', 'ilike', $like)->orWhere('products.description', 'ilike', $like));
        }

        if (filled($categoryId)) {
            $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('product_categories as pc')->whereColumn('pc.product_id', 'products.id')->where('pc.category_id', $categoryId));
        }

        match ($sort) {
            'price_asc' => $query->orderBy('products.price')->orderBy('products.id'),
            'price_desc' => $query->orderByDesc('products.price')->orderBy('products.id'),
            default => $query->orderBy('products.name')->orderBy('products.id'),
        };

        return $query->paginate(24)->withQueryString();
    }

    public function find(string $id): ?Product
    {
        return $this->listed()->select(self::PUBLIC_COLUMNS)
            ->selectRaw('(select name from accounts a where a.id = products.account_id) as seller_name')
            ->where('products.id', $id)->first();
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Product> */
    private function listed()
    {
        return Product::withoutGlobalScopes()->where('products.is_listed_in_marketplace', true)
            ->where('products.status', ProductStatus::Active->value)->whereNotNull('products.account_id');
    }
}
