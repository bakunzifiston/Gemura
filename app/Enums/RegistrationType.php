<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."RegistrationType".
 */
enum RegistrationType: string
{
    case Self = 'self';
    case Referred = 'referred';
    case Onboarded = 'onboarded';
}
