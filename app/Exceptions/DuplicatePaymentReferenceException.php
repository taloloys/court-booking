<?php

namespace App\Exceptions;

use RuntimeException;

class DuplicatePaymentReferenceException extends RuntimeException
{
    public function __construct(
        string $message = 'This payment reference number has already been submitted for this business.',
        public readonly ?string $referenceNumber = null,
    ) {
        parent::__construct($message);
    }
}
