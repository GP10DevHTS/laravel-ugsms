<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown when the account does not have enough balance (HTTP 402).
 */
final class InsufficientBalanceException extends UgSmsException
{
}
