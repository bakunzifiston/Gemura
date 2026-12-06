<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\ProductImage;
use App\Services\Market\MarketplaceService;
use App\Services\Market\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketplaceController extends Controller
{
    public function index(Request $request, MarketplaceService $market): View
    {
        $this->authorize('browse', Order::class);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'uuid'], 'sort' => ['nullable', 'in:name,price_asc,price_desc']]);

        return view('market.index', [
            'products' => $market->search($data['q'] ?? null, $data['category'] ?? null, $data['sort'] ?? 'name'),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $data,
        ]);
    }

    public function show(string $product, MarketplaceService $market): View
    {
        $this->authorize('browse', Order::class);
        $item = $market->find($product);
        abort_if($item === null, 404);

        return view('market.show', ['product' => $item]);
    }

    /** Only images of products that are listed and active; fixed content type. */
    public function image(string $image, MarketplaceService $market): StreamedResponse
    {
        $this->authorize('browse', Order::class);
        $row = ProductImage::withoutGlobalScopes()->find($image);
        abort_if($row === null || $market->find($row->product_id) === null || ! Storage::disk('local')->exists($row->image_url), 404);

        return Storage::disk('local')->response($row->image_url, null, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300', 'Content-Disposition' => 'inline',
        ]);
    }

    public function order(Request $request, OrderService $orders): RedirectResponse
    {
        $this->authorize('create', Order::class);
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'shipping_address' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $order = $orders->place([['product_id' => $data['product_id'], 'quantity' => $data['quantity']]], $data['shipping_address'], $request->user());

        return redirect()->route('orders.show', $order)->with('status', __('market.order_placed'));
    }
}
