<?php

namespace App\Policies;

class FlockMovementPolicy extends ChildResourcePolicy
{
    protected string $module = 'poultry';

    protected string $parent = 'flock';
}
