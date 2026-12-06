<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AccountStatus".
 */
enum AccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
