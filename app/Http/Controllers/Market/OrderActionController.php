<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Market\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderActionController extends Controller
{
    public function __invoke(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'in:accept,ship,deliver,cancel']]);
        $this->authorize($data['to'] === 'cancel' ? 'cancel' : 'fulfil', $order);

        match ($data['to']) {
            'accept' => $orders->accept($order, $request->user()),
            'ship' => $orders->ship($order, $request->user()),
            'deliver' => $orders->deliver($order, $request->user()),
            'cancel' => $orders->cancel($order, $request->user()),
        };

        return redirect()->route('orders.show', $order)->with('status', __('crud.messages.updated'));
    }
}
