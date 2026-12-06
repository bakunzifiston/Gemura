<?php

namespace App\Services\Market;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $status = $this->value($model, $data, 'status');
        $status = $status instanceof ProductStatus ? $status->value : $status;
        $listed = (bool) $this->value($model, $data, 'is_listed_in_marketplace');

        if ($creating) {
            $data['stock_quantity'] = 0; // stock only ever changes through a movement
        }

        $stock = $creating ? 0 : (int) $model->stock_quantity;

        // "out_of_stock" is derived from the stock level, never chosen by hand.
        if ($status === 'out_of_stock' || $status === 'active') {
            $data['status'] = $stock === 0 ? 'out_of_stock' : 'active';
            $status = $data['status'];
        }

        if ($listed && $status === 'inactive') {
            $this->fail('is_listed_in_marketplace', 'listing_requires_active');
        }

        if ($listed && bccomp((string) $this->value($model, $data, 'price'), '0', 2) <= 0) {
            $this->fail('is_listed_in_marketplace', 'listing_requires_price');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter([
            'product_has_history' => DB::table('inventory_movements')->where('product_id', $model->getKey())->exists()
                || DB::table('inventory_sales')->where('product_id', $model->getKey())->exists()
                || DB::table('order_items')->where('product_id', $model->getKey())->exists(),
        ]));
    }

    protected function afterDelete(Model $model, User $user): void
    {
        foreach (DB::table('product_images')->where('product_id', $model->getKey())->pluck('image_url') as $path) {
            Storage::disk('local')->delete($path);
        }
    }

    /** @param  list<string>  $categoryIds */
    public function syncCategories(Product $product, array $categoryIds, User $user): void
    {
        $ids = array_values(array_unique($categoryIds));

        if (Category::query()->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['category_ids' => __('resources.errors.category_invalid')]);
        }

        DB::transaction(function () use ($product, $ids, $user) {
            DB::table('product_categories')->where('product_id', $product->getKey())->delete();
            DB::table('product_categories')->insert(array_map(fn ($id) => ['id' => (string) Str::uuid(), 'product_id' => $product->getKey(), 'category_id' => $id, 'created_at' => now()], $ids));
            $this->audit->record('products.categories_set', 'products', (string) $product->getKey(), $user, ['category_ids' => $ids]);
        });
    }
}
