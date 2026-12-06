<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."InventorySalePaymentStatus".
 */
enum InventorySalePaymentStatus: string
{
    case Paid = 'paid';
    case Partial = 'partial';
    case Unpaid = 'unpaid';
}
