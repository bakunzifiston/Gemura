<?php

namespace App\Policies;

class PigBatchWeightPolicy extends ChildResourcePolicy
{
    protected string $module = 'pigs';

    protected string $parent = 'batch';
}
