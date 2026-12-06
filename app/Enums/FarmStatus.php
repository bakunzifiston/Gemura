<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."FarmStatus".
 */
enum FarmStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Archived = 'archived';
}
