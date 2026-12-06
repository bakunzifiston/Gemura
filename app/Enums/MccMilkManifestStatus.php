<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MccMilkManifestStatus".
 */
enum MccMilkManifestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Superseded = 'superseded';
}
