<?php

namespace App\Policies;

class AnimalHealthPolicy extends ChildResourcePolicy
{
    protected string $module = 'animals';

    protected string $parent = 'animal';
}
