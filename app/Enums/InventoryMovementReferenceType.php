<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."InventoryMovementReferenceType".
 */
enum InventoryMovementReferenceType: string
{
    case InventorySale = 'inventory_sale';
    case StockAdjustment = 'stock_adjustment';
    case Purchase = 'purchase';
    case Transfer = 'transfer';
}
