<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Contracts;

use GP10DevHTS\UgSms\DTOs\ApiResponse;

/**
 * Low-level contract for HTTP communication with the UGSMS API.
 */
interface UgSmsClientInterface
{
    /**
     * Send a GET request to a documented endpoint.
     *
     * @param  bool  $sandboxable  Whether UGSMS documents a sandbox variant for this endpoint.
     */
    public function get(string $path, bool $sandboxable = false): ApiResponse;

    /**
     * Send a POST request to a documented endpoint. POST requests are never retried.
     *
     * @param  array<string, mixed>  $payload
     * @param  bool  $sandboxable  Whether UGSMS documents a sandbox variant for this endpoint.
     * @param  array<string, string>  $headers
     */
    public function post(string $path, array $payload, bool $sandboxable = false, array $headers = []): ApiResponse;
}
