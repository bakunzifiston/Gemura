<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."FeedPostStatus".
 */
enum FeedPostStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Deleted = 'deleted';
}
