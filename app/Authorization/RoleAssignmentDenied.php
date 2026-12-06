<?php

namespace App\Authorization;

use RuntimeException;

class RoleAssignmentDenied extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
