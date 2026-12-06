<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;

class PayrollDeductionPolicy extends ChildResourcePolicy
{
    protected string $module = 'payroll';

    protected string $parent = 'payslip';

    protected function visibleToActive(Model $resource): bool
    {
        return true;
    }
}
