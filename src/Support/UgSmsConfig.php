<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Support;

use GP10DevHTS\UgSms\Exceptions\InvalidConfigurationException;

/**
 * Immutable, validated package configuration.
 */
final class UgSmsConfig
{
    public function __construct(
        public readonly string $apiKey,
        public readonly string $baseUrl,
        public readonly ?string $senderId,
        public readonly int $timeout,
        public readonly int $connectTimeout,
        public readonly int $retryTimes,
        public readonly int $retryDelay,
        public readonly bool $sandbox,
    ) {
    }

    /**
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidConfigurationException
     */
    public static function fromArray(array $config): self
    {
        $apiKey = trim((string) ($config['api_key'] ?? ''));

        if ($apiKey === '') {
            throw new InvalidConfigurationException(
                'The UGSMS API key is not configured. Set UGSMS_API_KEY or the ugsms.api_key config value.'
            );
        }

        $baseUrl = trim((string) ($config['base_url'] ?? ''));
        $baseUrl = $baseUrl === '' ? 'https://www.ugsms.com/api/v2' : rtrim($baseUrl, '/');
        $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));

        $validBaseUrl = $baseUrl !== ''
            && filter_var($baseUrl, FILTER_VALIDATE_URL) !== false
            && in_array($scheme, ['http', 'https'], true);

        if (! $validBaseUrl) {
            throw new InvalidConfigurationException(
                'The UGSMS base URL must be an absolute HTTP or HTTPS URL.'
            );
        }

        if (parse_url($baseUrl, PHP_URL_QUERY) !== null || parse_url($baseUrl, PHP_URL_FRAGMENT) !== null) {
            throw new InvalidConfigurationException(
                'The UGSMS base URL must not contain a query string or fragment.'
            );
        }

        $senderId = $config['sender_id'] ?? null;
        $senderId = is_string($senderId) && trim($senderId) !== '' ? trim($senderId) : null;

        $retry = $config['retry'] ?? [];
        $retry = is_array($retry) ? $retry : [];

        return new self(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            senderId: $senderId,
            timeout: self::positiveInteger($config['timeout'] ?? 30, 'timeout', 30),
            connectTimeout: self::positiveInteger($config['connect_timeout'] ?? 10, 'connect timeout', 10),
            retryTimes: self::nonNegativeInteger($retry['times'] ?? 0, 'retry times', 0),
            retryDelay: self::nonNegativeInteger($retry['delay'] ?? 200, 'retry delay', 200),
            sandbox: self::boolean($config['sandbox'] ?? false),
        );
    }

    /**
     * The documented sandbox URL, derived from the live base URL.
     */
    public function sandboxBaseUrl(): string
    {
        if (str_ends_with($this->baseUrl, '/sandbox')) {
            return $this->baseUrl;
        }

        return $this->baseUrl.'/sandbox';
    }

    /**
     * @throws InvalidConfigurationException
     */
    private static function positiveInteger(mixed $value, string $name, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (! is_numeric($value) || (int) $value <= 0) {
            throw new InvalidConfigurationException(
                "The UGSMS {$name} must be a positive integer."
            );
        }

        return (int) $value;
    }

    /**
     * @throws InvalidConfigurationException
     */
    private static function nonNegativeInteger(mixed $value, string $name, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (! is_numeric($value) || (int) $value < 0) {
            throw new InvalidConfigurationException(
                "The UGSMS {$name} must be zero or a positive integer."
            );
        }

        return (int) $value;
    }

    private static function boolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
