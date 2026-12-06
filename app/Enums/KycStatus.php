<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."KycStatus".
 */
enum KycStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
