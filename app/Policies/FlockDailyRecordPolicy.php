<?php

namespace App\Policies;

class FlockDailyRecordPolicy extends ChildResourcePolicy
{
    protected string $module = 'poultry';

    protected string $parent = 'flock';
}
