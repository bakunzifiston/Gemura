<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."FlockMovementType".
 */
enum FlockMovementType: string
{
    case Intake = 'intake';
    case Sale = 'sale';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Adjustment = 'adjustment';
}
