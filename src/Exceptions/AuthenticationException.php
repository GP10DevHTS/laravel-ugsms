<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown when the API key is missing, invalid, or expired (HTTP 401).
 */
final class AuthenticationException extends UgSmsException
{
}
