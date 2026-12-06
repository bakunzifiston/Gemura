<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."MccDeliverySourceType".
 */
enum MccDeliverySourceType: string
{
    case Direct = 'direct';
    case UmucundaA = 'umucunda_a';
    case UmucundaB = 'umucunda_b';
}
