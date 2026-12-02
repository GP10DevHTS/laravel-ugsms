<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

use Throwable;

/**
 * Thrown when the API rate limit is exceeded (HTTP 429).
 */
final class RateLimitException extends UgSmsException
{
    /**
     * @param  array<int|string, mixed>  $errors
     */
    public function __construct(
        string $message,
        ?string $apiMessage = null,
        array $errors = [],
        private readonly ?int $retryAfter = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 429, $apiMessage, $errors, $previous);
    }

    /**
     * The number of seconds to wait before retrying, when UGSMS provides it.
     */
    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
