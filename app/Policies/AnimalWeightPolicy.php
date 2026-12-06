<?php

namespace App\Policies;

class AnimalWeightPolicy extends ChildResourcePolicy
{
    protected string $module = 'animals';

    protected string $parent = 'animal';
}
