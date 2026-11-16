<?php

namespace App\Exceptions;

use RuntimeException;

class SharedReferenceException extends RuntimeException
{
    public function __construct(public readonly array $matches, public readonly bool $isCheque = false)
    {
        parent::__construct('This reference is already recorded on another invoice.');
    }
}