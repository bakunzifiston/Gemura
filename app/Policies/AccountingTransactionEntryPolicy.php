<?php

namespace App\Policies;

class AccountingTransactionEntryPolicy extends ChildResourcePolicy
{
    protected string $module = 'accounting';

    protected string $parent = 'transaction';
}
