<?php

namespace App\Policies;

class ChargePolicy extends AccountResourcePolicy
{
    protected string $module = 'payroll';
}
