<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."InventorySaleBuyerType".
 */
enum InventorySaleBuyerType: string
{
    case Supplier = 'supplier';
    case Customer = 'customer';
    case Other = 'other';
}
