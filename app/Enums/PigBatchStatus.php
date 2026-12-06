<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."PigBatchStatus".
 */
enum PigBatchStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';
}
