<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."ProductStatus".
 */
enum ProductStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case OutOfStock = 'out_of_stock';
}
