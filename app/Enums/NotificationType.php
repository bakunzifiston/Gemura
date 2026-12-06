<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."NotificationType".
 */
enum NotificationType: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';
    case Success = 'success';
}
