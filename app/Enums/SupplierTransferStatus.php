<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."SupplierTransferStatus".
 */
enum SupplierTransferStatus: string
{
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case PartiallyAccepted = 'partially_accepted';
    case Rejected = 'rejected';
}
