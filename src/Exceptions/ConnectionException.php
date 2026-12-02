<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

use Throwable;

/**
 * Thrown when a network connection to UGSMS cannot be established.
 */
final class ConnectionException extends UgSmsException
{
    public function __construct(string $message = 'Unable to connect to the UGSMS API.', ?Throwable $previous = null)
    {
        parent::__construct($message, null, null, [], $previous);
    }
}
