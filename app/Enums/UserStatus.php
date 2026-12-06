<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."UserStatus".
 */
enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
