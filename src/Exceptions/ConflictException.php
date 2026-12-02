<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown when an idempotency or duplicate-protection key conflicts (HTTP 409).
 */
final class ConflictException extends UgSmsException
{
}
