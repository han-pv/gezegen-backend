<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking rule was broken (not enough seats, payment time over, already cancelled ...).
 * The API answers 422 with {"message": ..., "code": ...}. The admin panel shows the message.
 */
class BookingException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'booking_error')
    {
        parent::__construct($message);
    }
}
