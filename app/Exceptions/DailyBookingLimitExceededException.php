<?php

namespace App\Exceptions;

use RuntimeException;

class DailyBookingLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly int $limit,
        public readonly int $currentCount,
        string $message = '',
    ) {
        parent::__construct(
            $message !== ''
                ? $message
                : "Daily limit reached: maximum {$limit} active or waitlisted hours per customer per business per day."
        );
    }
}
