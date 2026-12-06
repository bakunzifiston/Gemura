<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."CalvingOutcome".
 */
enum CalvingOutcome: string
{
    case Live = 'live';
    case Stillborn = 'stillborn';
    case Aborted = 'aborted';
}
