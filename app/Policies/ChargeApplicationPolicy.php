<?php

namespace App\Policies;

class ChargeApplicationPolicy extends ChildResourcePolicy
{
    protected string $module = 'payroll';

    protected string $parent = 'charge';
}
