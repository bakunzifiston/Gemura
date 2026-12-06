<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AnimalStatus".
 */
enum AnimalStatus: string
{
    case Active = 'active';
    case Lactating = 'lactating';
    case Dry = 'dry';
    case Pregnant = 'pregnant';
    case Sick = 'sick';
    case Sold = 'sold';
    case Dead = 'dead';
    case Culled = 'culled';
}
