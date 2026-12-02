<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown when UGSMS returns a server error (HTTP 5xx).
 */
final class ServerException extends UgSmsException
{
}
