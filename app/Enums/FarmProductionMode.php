<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."FarmProductionMode".
 */
enum FarmProductionMode: string
{
    case Dairy = 'dairy';
    case Meat = 'meat';
    case Eggs = 'eggs';
    case Breeding = 'breeding';
}
