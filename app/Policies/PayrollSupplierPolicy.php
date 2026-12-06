<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;

/** Visibility comes from the model's supplier-relationship scope; the policy adds the permission. */
class PayrollSupplierPolicy extends AccountResourcePolicy
{
    protected string $module = 'payroll';

    protected function visibleToActive(Model $resource): bool
    {
        return true;
    }
}
