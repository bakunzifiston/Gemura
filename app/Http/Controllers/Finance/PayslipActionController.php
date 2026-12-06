<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\PayrollPayslip;
use App\Services\Finance\PayslipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PayslipActionController extends Controller
{
    public function pay(Request $request, PayrollPayslip $payslip, PayslipService $service): RedirectResponse
    {
        $this->authorize('pay', $payslip);
        $data = $request->validate(['payment_date' => ['nullable', 'date', 'before_or_equal:now']]);

        $service->pay($payslip, $data['payment_date'] ?? null, $request->user());

        return redirect()->route('payslips.show', $payslip)->with('status', __('finance.payroll.paid'));
    }

    public function deduct(Request $request, PayrollPayslip $payslip, PayslipService $service): RedirectResponse
    {
        $this->authorize('deduct', $payslip);
        $data = $request->validate([
            'loan_id' => ['required_without:inventory_sale_id', 'prohibits:inventory_sale_id', 'nullable', 'uuid'],
            'inventory_sale_id' => ['required_without:loan_id', 'prohibits:loan_id', 'nullable', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
        ]);

        if (filled($data['inventory_sale_id'] ?? null)) {
            $service->deductInventorySale($payslip, $data['inventory_sale_id'], (string) $data['amount'], $request->user());
        } else {
            $service->deductLoan($payslip, $data['loan_id'], (string) $data['amount'], $request->user());
        }

        return redirect()->route('payslips.show', $payslip)->with('status', __('finance.payroll.deducted'));
    }
}
