<?php

namespace App\Policies;

class PayrollPeriodPolicy extends PlatformResourcePolicy
{
    protected string $permission = 'platform.chart_of_accounts.manage';
}
