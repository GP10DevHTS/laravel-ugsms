<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

/**
 * A parsed successful HTTP response from the UGSMS API.
 */
final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        private readonly array $body,
        private readonly int $httpStatus,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function body(): array
    {
        return $this->body;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * Whether the API's top-level "success" flag is true.
     */
    public function successful(): bool
    {
        return ($this->body['success'] ?? true) === true;
    }

    public function message(): ?string
    {
        $message = $this->body['message'] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $data = $this->body['data'] ?? null;

        return is_array($data) ? $data : [];
    }

    public function isSandbox(): bool
    {
        return ($this->body['sandbox'] ?? false) === true;
    }

    public function note(): ?string
    {
        $note = $this->body['note'] ?? null;

        return is_string($note) && $note !== '' ? $note : null;
    }
}
