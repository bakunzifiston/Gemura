<?php

namespace App\Http\Controllers\Market;

use App\Enums\InventoryMovementType;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Audit\AuditLogger;
use App\Services\Market\ProductService;
use App\Services\Market\StockService;
use App\Services\Media\ImageSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductActionController extends Controller
{
    public const MAX_IMAGES = 8;

    public function adjust(Request $request, Product $product, StockService $stock): RedirectResponse
    {
        $this->authorize('adjust', $product);
        $data = $request->validate([
            'type' => ['required', Rule::in(['adjustment_in', 'adjustment_out', 'purchase_in'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'unit_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);

        $stock->adjust($product, InventoryMovementType::from($data['type']), (int) $data['quantity'], $data['reason'], isset($data['unit_price']) ? (string) $data['unit_price'] : null, $request->user());

        return redirect()->route('products.show', $product)->with('status', __('market.stock_updated'));
    }

    public function categories(Request $request, Product $product, ProductService $service): RedirectResponse
    {
        $this->authorize('adjust', $product);
        $data = $request->validate(['category_ids' => ['nullable', 'array', 'max:20'], 'category_ids.*' => ['uuid']]);

        $service->syncCategories($product, $data['category_ids'] ?? [], $request->user());

        return redirect()->route('products.show', $product)->with('status', __('crud.messages.updated'));
    }

    public function showImage(Product $product, string $image): StreamedResponse
    {
        $this->authorize('view', $product);
        $row = ProductImage::query()->where('product_id', $product->getKey())->findOrFail($image);
        abort_unless(Storage::disk('local')->exists($row->image_url), 404);

        return Storage::disk('local')->response($row->image_url, null, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300', 'Content-Disposition' => 'inline',
        ]);
    }

    public function storeImage(Request $request, Product $product, AuditLogger $audit, ImageSanitizer $images): RedirectResponse
    {
        $this->authorize('adjust', $product);
        $request->validate(['image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        DB::transaction(function () use ($request, $product, $audit, $images) {
            DB::table('products')->where('id', $product->getKey())->lockForUpdate()->first();
            $existing = ProductImage::query()->where('product_id', $product->getKey())->count();

            if ($existing >= self::MAX_IMAGES) {
                abort(422, __('resources.errors.too_many_images'));
            }

            $path = "products/{$product->account_id}/".Str::uuid().'.jpg';
            Storage::disk('local')->put($path, $images->toJpeg((string) $request->file('image')->getRealPath(), 'image'));

            (new ProductImage)->forceFill(['product_id' => $product->getKey(), 'image_url' => $path, 'is_primary' => $existing === 0, 'sort_order' => $existing])->save();
            $audit->record('products.image_added', 'products', (string) $product->getKey(), $request->user());
        });

        return redirect()->route('products.show', $product)->with('status', __('crud.messages.updated'));
    }

    public function destroyImage(Request $request, Product $product, string $image, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('adjust', $product);
        $row = ProductImage::query()->where('product_id', $product->getKey())->findOrFail($image);

        DB::transaction(function () use ($row, $product, $request, $audit) {
            Storage::disk('local')->delete($row->image_url);
            $wasPrimary = $row->is_primary;
            $row->delete();

            if ($wasPrimary && ($next = ProductImage::query()->where('product_id', $product->getKey())->orderBy('sort_order')->orderBy('created_at')->first())) {
                $next->forceFill(['is_primary' => true])->save();
            }

            $audit->record('products.image_removed', 'products', (string) $product->getKey(), $request->user());
        });

        return redirect()->route('products.show', $product)->with('status', __('crud.messages.deleted'));
    }
}
