<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base exception for every error raised by the package.
 */
class UgSmsException extends RuntimeException
{
    /**
     * @param  array<int|string, mixed>  $errors
     */
    public function __construct(
        string $message,
        private readonly ?int $httpStatus = null,
        private readonly ?string $apiMessage = null,
        private readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * The HTTP status returned by UGSMS, when the failure came from an API response.
     */
    public function httpStatus(): ?int
    {
        return $this->httpStatus;
    }

    /**
     * The human-readable message returned by UGSMS, when available.
     */
    public function apiMessage(): ?string
    {
        return $this->apiMessage;
    }

    /**
     * Validation or field-level errors returned by UGSMS, when available.
     *
     * @return array<int|string, mixed>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
