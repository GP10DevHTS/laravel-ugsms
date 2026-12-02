<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

use JsonSerializable;

/**
 * Base class for developer-facing response objects.
 */
abstract class Response implements JsonSerializable
{
    public function __construct(protected readonly ApiResponse $response)
    {
    }

    /**
     * Whether the API's top-level "success" flag is true.
     *
     * Bulk requests can return a successful HTTP response with "success": false
     * for partial delivery. Inspect failedMessages() for per-recipient errors.
     */
    public function successful(): bool
    {
        return $this->response->successful();
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    /**
     * The top-level API message, when present.
     */
    public function message(): ?string
    {
        return $this->response->message();
    }

    /**
     * The top-level API "data" object, or the payment object for payments.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->response->data();
    }

    /**
     * The complete decoded API response body.
     *
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->response->body();
    }

    public function httpStatus(): int
    {
        return $this->response->httpStatus();
    }

    public function isSandbox(): bool
    {
        return $this->response->isSandbox();
    }

    public function note(): ?string
    {
        return $this->response->note();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw();
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->raw();
    }

    protected function stringValue(string $key): ?string
    {
        $value = $this->data()[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    protected function integerValue(string $key): ?int
    {
        $value = $this->data()[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    protected function numberValue(string $key): ?float
    {
        $value = $this->data()[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function arrayValue(string $key): array
    {
        $value = $this->data()[$key] ?? null;

        return is_array($value) ? $value : [];
    }
}
