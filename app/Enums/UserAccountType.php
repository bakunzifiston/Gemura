<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."UserAccountType".
 */
enum UserAccountType: string
{
    case Mcc = 'mcc';
    case Agent = 'agent';
    case Collector = 'collector';
    case Veterinarian = 'veterinarian';
    case Supplier = 'supplier';
    case Customer = 'customer';
    case Farmer = 'farmer';
    case Owner = 'owner';
}
