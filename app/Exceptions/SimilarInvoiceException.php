<?php

namespace App\Exceptions;

use RuntimeException;

class SimilarInvoiceException extends RuntimeException
{
    public function __construct(
        public readonly string $invoiceNumber,
        public readonly string $total,
        public readonly string $when,
    ) {
        parent::__construct('A similar invoice was created a moment ago.');
    }
}