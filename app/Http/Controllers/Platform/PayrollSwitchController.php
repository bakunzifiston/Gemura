<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Finance\PayrollPaymentSwitch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The global payroll payment switch. Only a platform administrator holding platform.payroll.switch; every change is audited. */
class PayrollSwitchController extends Controller
{
    public function show(PayrollPaymentSwitch $switch): View
    {
        return view('admin.payroll-switch', [
            'serverAllows' => $switch->serverAllows(), 'platformOn' => $switch->platformState(), 'effective' => $switch->isEnabled(),
            'last' => $switch->lastChange(), 'history' => $switch->history(),
        ]);
    }

    public function update(Request $request, PayrollPaymentSwitch $switch): RedirectResponse
    {
        $data = $request->validate(['enable' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:255']]);
        $switch->change($request->user(), (bool) $data['enable'], $data['reason']);

        return back()->with('status', __('finance.payroll_switch.saved'));
    }
}
