<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."InteractionType".
 */
enum InteractionType: string
{
    case Like = 'like';
    case Share = 'share';
    case Comment = 'comment';
    case Bookmark = 'bookmark';
}
