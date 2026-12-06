<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."BreedingOutcome".
 */
enum BreedingOutcome: string
{
    case Pregnant = 'pregnant';
    case NotPregnant = 'not_pregnant';
    case Unknown = 'unknown';
}
