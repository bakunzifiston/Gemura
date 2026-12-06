<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."RelationshipStatus".
 */
enum RelationshipStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
