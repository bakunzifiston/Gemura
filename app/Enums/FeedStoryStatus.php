<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."FeedStoryStatus".
 */
enum FeedStoryStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
}
