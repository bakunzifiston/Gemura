<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AnimalSource".
 */
enum AnimalSource: string
{
    case BornOnFarm = 'born_on_farm';
    case Purchased = 'purchased';
    case Donated = 'donated';
    case Other = 'other';
}
