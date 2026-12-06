<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."LocationType".
 */
enum LocationType: string
{
    case Country = 'COUNTRY';
    case Province = 'PROVINCE';
    case District = 'DISTRICT';
    case Sector = 'SECTOR';
    case Cell = 'CELL';
    case Village = 'VILLAGE';
}
