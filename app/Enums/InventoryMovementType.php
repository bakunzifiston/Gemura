<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."InventoryMovementType".
 */
enum InventoryMovementType: string
{
    case SaleOut = 'sale_out';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case PurchaseIn = 'purchase_in';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
}
