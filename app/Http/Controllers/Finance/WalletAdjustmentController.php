<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Services\Finance\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WalletAdjustmentController extends Controller
{
    public function store(Request $request, Wallet $wallet, WalletService $service): RedirectResponse
    {
        $this->authorize('adjust', $wallet);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'between:-9999999999999.99,9999999999999.99'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $service->adjust($wallet, (string) $data['amount'], $data['reason'], $request->user());

        return redirect()->route('wallets.show', $wallet)->with('status', __('finance.wallet.adjusted'));
    }
}
