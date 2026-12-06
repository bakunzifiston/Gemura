<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."BreedingMethod".
 */
enum BreedingMethod: string
{
    case Natural = 'natural';
    case ArtificialInsemination = 'artificial_insemination';
}
