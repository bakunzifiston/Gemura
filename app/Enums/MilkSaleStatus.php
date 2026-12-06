<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MilkSaleStatus".
 */
enum MilkSaleStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Deleted = 'deleted';
}
