<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Http;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\DTOs\ApiResponse;
use GP10DevHTS\UgSms\Exceptions\ApiException;
use GP10DevHTS\UgSms\Exceptions\AuthenticationException;
use GP10DevHTS\UgSms\Exceptions\ConflictException;
use GP10DevHTS\UgSms\Exceptions\ConnectionException;
use GP10DevHTS\UgSms\Exceptions\InsufficientBalanceException;
use GP10DevHTS\UgSms\Exceptions\NotFoundException;
use GP10DevHTS\UgSms\Exceptions\RateLimitException;
use GP10DevHTS\UgSms\Exceptions\SandboxNotSupportedException;
use GP10DevHTS\UgSms\Exceptions\ServerException;
use GP10DevHTS\UgSms\Exceptions\UnexpectedResponseException;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Support\UgSmsConfig;
use Illuminate\Http\Client\ConnectionException as LaravelConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as LaravelResponse;

/**
 * Centralised HTTP transport for UGSMS API v2.
 *
 * Authentication uses the documented X-API-Key header. API keys are never
 * placed in URLs, request bodies, exception messages, or logs.
 */
final class UgSmsClient implements UgSmsClientInterface
{
    public function __construct(
        private readonly Factory $http,
        private readonly UgSmsConfig $config,
    ) {
    }

    public function get(string $path, bool $sandboxable = false): ApiResponse
    {
        $url = $this->url($path, $sandboxable);

        $response = $this->sendWithRetries(
            fn (): LaravelResponse => $this->pendingRequest()->get($url)
        );

        return $this->parse($response);
    }

    public function post(string $path, array $payload, bool $sandboxable = false, array $headers = []): ApiResponse
    {
        $url = $this->url($path, $sandboxable);

        try {
            $response = $this->pendingRequest()
                ->withHeaders($headers)
                ->post($url, $payload);
        } catch (LaravelConnectionException $exception) {
            throw new ConnectionException(
                'Unable to connect to the UGSMS API. Check your network connection and try again.',
                $exception,
            );
        }

        return $this->parse($response);
    }

    private function pendingRequest(): PendingRequest
    {
        return $this->http
            ->withHeaders([
                'X-API-Key' => $this->config->apiKey,
            ])
            ->acceptJson()
            ->asJson()
            ->timeout($this->config->timeout)
            ->connectTimeout($this->config->connectTimeout);
    }

    private function url(string $path, bool $sandboxable): string
    {
        if ($this->config->sandbox && ! $sandboxable) {
            throw new SandboxNotSupportedException(
                'UGSMS does not document a sandbox variant for this endpoint. Disable sandbox mode to call it.'
            );
        }

        $baseUrl = $this->config->sandbox ? $this->config->sandboxBaseUrl() : $this->config->baseUrl;

        return rtrim($baseUrl, '/').'/'.ltrim($path, '/');
    }

    /**
     * Retry only safe GET requests, and only when explicitly enabled. This method
     * is never used for POST requests, so SMS and payment requests cannot be
     * duplicated by transport retries.
     */
    private function sendWithRetries(callable $send): LaravelResponse
    {
        $attempts = $this->config->retryTimes + 1;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = $send();
            } catch (LaravelConnectionException $exception) {
                if ($attempt < $attempts) {
                    $this->sleep($this->config->retryDelay);

                    continue;
                }

                throw new ConnectionException(
                    'Unable to connect to the UGSMS API. Check your network connection and try again.',
                    $exception,
                );
            }

            if (! $this->isRetryable($response) || $attempt >= $attempts) {
                return $response;
            }

            $delay = $this->config->retryDelay;

            if ($response->status() === 429) {
                $retryAfter = $this->retryAfterSeconds($response);

                if ($retryAfter !== null) {
                    $delay = max($delay, $retryAfter * 1000);
                }
            }

            $this->sleep($delay);
        }

        throw new ConnectionException('Unable to connect to the UGSMS API.');
    }

    private function isRetryable(LaravelResponse $response): bool
    {
        return $response->status() === 429 || $response->serverError();
    }

    /**
     * @throws UnexpectedResponseException
     */
    private function parse(LaravelResponse $response): ApiResponse
    {
        $body = $response->json();
        $decoded = is_array($body) ? $body : null;

        if (! $response->successful()) {
            $this->throwForError($response, $decoded);
        }

        if ($decoded === null) {
            throw new UnexpectedResponseException(
                'UGSMS returned a response that could not be decoded as a JSON object.'
            );
        }

        return new ApiResponse($decoded, $response->status());
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function throwForError(LaravelResponse $response, ?array $body): never
    {
        $status = $response->status();
        $apiMessage = $this->redactString(
            is_string($body['message'] ?? null) ? $body['message'] : null
        );
        $errors = is_array($body['errors'] ?? null)
            ? $this->redactArray($body['errors'])
            : [];

        $message = $apiMessage !== null
            ? "UGSMS API request failed (HTTP {$status}): {$apiMessage}"
            : "UGSMS API request failed with HTTP status {$status}.";

        throw match (true) {
            $status === 401 => new AuthenticationException($message, $status, $apiMessage, $errors),
            $status === 402 => new InsufficientBalanceException($message, $status, $apiMessage, $errors),
            $status === 404 => new NotFoundException($message, $status, $apiMessage, $errors),
            $status === 409 => new ConflictException($message, $status, $apiMessage, $errors),
            $status === 429 => new RateLimitException(
                $message,
                $apiMessage,
                $errors,
                $this->retryAfterSeconds($response),
            ),
            $status >= 500 => new ServerException($message, $status, $apiMessage, $errors),
            in_array($status, [400, 422], true) => new ValidationException($message, $status, $apiMessage, $errors),
            default => new ApiException($message, $status, $apiMessage, $errors),
        };
    }

    private function retryAfterSeconds(LaravelResponse $response): ?int
    {
        $value = trim((string) $response->header('Retry-After'));

        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return max(0, (int) $value);
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? null : max(0, $timestamp - time());
    }

    private function sleep(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }

    private function redactString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return str_replace($this->config->apiKey, '[redacted]', $value);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    private function redactArray(array $values): array
    {
        return array_map(function (mixed $value): mixed {
            if (is_string($value)) {
                return $this->redactString($value);
            }

            if (is_array($value)) {
                return $this->redactArray($value);
            }

            return $value;
        }, $values);
    }
}
