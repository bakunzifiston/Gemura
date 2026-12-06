<?php

namespace App\Http\Controllers\Dairy;

use App\Enums\MilkSaleStatus;
use App\Http\Controllers\Controller;
use App\Models\MilkSale;
use App\Services\Dairy\MilkSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MilkSaleActionController extends Controller
{
    public function transition(Request $request, MilkSale $sale, MilkSaleService $service): RedirectResponse
    {
        $this->authorize('transition', $sale);

        $data = $request->validate([
            'to' => ['required', Rule::enum(MilkSaleStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->transition($sale, MilkSaleStatus::from($data['to']), $request->user(), $data['reason'] ?? null);

        return redirect()->route('milk-sales.show', $sale)->with('status', __('crud.messages.updated'));
    }

    public function pay(Request $request, MilkSale $sale, MilkSaleService $service): RedirectResponse
    {
        $this->authorize('pay', $sale);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'method' => ['required', Rule::in(MilkSaleService::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $service->recordPayment($sale, $data, $request->user());

        return redirect()->route('milk-sales.show', $sale)->with('status', __('dairy.payment_recorded'));
    }
}
