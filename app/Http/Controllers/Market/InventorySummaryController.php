<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class InventorySummaryController extends Controller
{
    /** Valuation is at SELLING price: the schema has no cost price (documented limitation). */
    public function __invoke(): View
    {
        $this->authorize('viewAny', Product::class);

        return view('market.summary', [
            'totals' => Product::query()->selectRaw('count(*) as products, coalesce(sum(stock_quantity),0) as units, coalesce(sum(stock_quantity * price),0) as value')->first(),
            'low' => Product::query()->whereNotNull('min_stock_level')->whereColumn('stock_quantity', '<=', 'min_stock_level')->orderBy('stock_quantity')->limit(50)->get(['id', 'name', 'stock_quantity', 'min_stock_level']),
            'receivables' => DB::table('inventory_sales as s')->join('products as p', 'p.id', '=', 's.product_id')->where('p.account_id', app(\App\Authorization\ActiveAccountContext::class)->requireAccountId())
                ->selectRaw('coalesce(sum(s.total_amount - s.amount_paid),0) as outstanding')->value('outstanding'),
        ]);
    }
}
