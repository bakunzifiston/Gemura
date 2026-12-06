<?php

namespace App\Policies;

class LoanPolicy extends AccountResourcePolicy
{
    protected string $module = 'loans';
}
