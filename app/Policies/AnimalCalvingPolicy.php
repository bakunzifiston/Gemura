<?php

namespace App\Policies;

class AnimalCalvingPolicy extends ChildResourcePolicy
{
    protected string $module = 'animals';

    protected string $parent = 'mother';
}
