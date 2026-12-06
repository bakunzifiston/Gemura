<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."PoultryFlockStatus".
 */
enum PoultryFlockStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';
}
