<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MccSourceResolutionStatus".
 */
enum MccSourceResolutionStatus: string
{
    case Unresolved = 'unresolved';
    case Resolved = 'resolved';
    case SecondaryTest = 'secondary_test';
    case Frozen = 'frozen';
    case AutoZero = 'auto_zero';
}
