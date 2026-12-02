<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

/**
 * Thrown when sandbox mode is enabled but an endpoint has no documented sandbox variant.
 */
final class SandboxNotSupportedException extends UgSmsException
{
}
