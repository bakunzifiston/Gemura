<?php

namespace App\Services\Farm;

use RuntimeException;

/**
 * A record cannot be deleted because history depends on it.
 */
class ResourceDeletionBlocked extends RuntimeException
{
    /**
     * @param  list<string>  $reasons  translation keys / plain reasons
     */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct('Deletion blocked: '.implode(', ', $reasons));
    }
}
