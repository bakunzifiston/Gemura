<?php

namespace App\Policies;

class LoanRepaymentPolicy extends ChildResourcePolicy
{
    protected string $module = 'loans';

    protected string $parent = 'loan';
}
