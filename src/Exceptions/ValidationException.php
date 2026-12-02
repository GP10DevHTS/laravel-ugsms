<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown for locally invalid input or an API validation failure (HTTP 400/422).
 */
final class ValidationException extends UgSmsException
{
}
