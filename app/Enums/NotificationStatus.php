<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."NotificationStatus".
 */
enum NotificationStatus: string
{
    case Unread = 'unread';
    case Read = 'read';
    case Archived = 'archived';
}
