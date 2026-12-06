<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * A payslip is visible to the paying account and to its supplier (the model scope decides), but only
 * the paying side may pay it or deduct from it.
 */
class PayrollPayslipPolicy extends AccountResourcePolicy
{
    protected string $module = 'payroll';

    protected function visibleToActive(Model $resource): bool
    {
        return true;
    }

    public function pay(User $user, Model $payslip): bool
    {
        return $this->hasAny($user, ['payroll.approve']) && $this->payerSide($payslip);
    }

    public function deduct(User $user, Model $payslip): bool
    {
        return $this->hasAny($user, ['payroll.create']) && $this->payerSide($payslip);
    }

    private function payerSide(Model $payslip): bool
    {
        $payslip->loadMissing('run');

        return $payslip->run?->account_id === $this->context->accountId();
    }
}
