<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AccountMembershipStatus".
 */
enum AccountMembershipStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
}
