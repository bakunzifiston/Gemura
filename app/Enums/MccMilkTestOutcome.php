<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MccMilkTestOutcome".
 */
enum MccMilkTestOutcome: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
