<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\InventorySale;
use App\Services\Market\InventorySaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventorySaleActionController extends Controller
{
    public function pay(Request $request, InventorySale $sale, InventorySaleService $service): RedirectResponse
    {
        $this->authorize('pay', $sale);
        $data = $request->validate(['amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999999999.99']]);

        $service->recordPayment($sale, (string) $data['amount'], $request->user());

        return redirect()->route('inventory-sales.show', $sale)->with('status', __('market.payment_recorded'));
    }
}
