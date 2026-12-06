<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."UserAccountStatus".
 */
enum UserAccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
