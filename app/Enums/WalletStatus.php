<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."WalletStatus".
 */
enum WalletStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
