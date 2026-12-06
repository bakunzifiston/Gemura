<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AccountType".
 */
enum AccountType: string
{
    case Tenant = 'tenant';
    case Branch = 'branch';
    case Admin = 'admin';
}
