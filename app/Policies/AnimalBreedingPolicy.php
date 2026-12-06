<?php

namespace App\Policies;

class AnimalBreedingPolicy extends ChildResourcePolicy
{
    protected string $module = 'animals';

    protected string $parent = 'animal';
}
