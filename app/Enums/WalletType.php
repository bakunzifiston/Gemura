<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."WalletType".
 */
enum WalletType: string
{
    case Saving = 'saving';
    case Regular = 'regular';
}
