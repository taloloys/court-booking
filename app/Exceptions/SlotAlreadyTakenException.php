<?php

namespace App\Exceptions;

use RuntimeException;

class SlotAlreadyTakenException extends RuntimeException
{
    public function __construct(
        string $message = 'This time slot was just reserved by another customer.',
        public readonly ?int $bookableUnitId = null,
        public readonly ?string $date = null,
        public readonly ?string $startTime = null,
    ) {
        parent::__construct($message);
    }
}
