<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Unit;

use GP10DevHTS\UgSms\Exceptions\InvalidConfigurationException;
use GP10DevHTS\UgSms\Support\UgSmsConfig;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    public function test_it_builds_a_valid_configuration(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig());

        $this->assertSame('test-api-key', $config->apiKey);
        $this->assertSame('https://www.ugsms.com/api/v2', $config->baseUrl);
        $this->assertSame('UGSMS', $config->senderId);
        $this->assertSame(30, $config->timeout);
        $this->assertSame(10, $config->connectTimeout);
        $this->assertSame(2, $config->retryTimes);
        $this->assertSame(200, $config->retryDelay);
        $this->assertFalse($config->sandbox);
    }

    public function test_it_uses_documented_defaults_when_optional_values_are_missing(): void
    {
        $config = UgSmsConfig::fromArray(['api_key' => 'test-api-key']);

        $this->assertSame('https://www.ugsms.com/api/v2', $config->baseUrl);
        $this->assertNull($config->senderId);
        $this->assertSame(30, $config->timeout);
        $this->assertSame(10, $config->connectTimeout);
        $this->assertSame(0, $config->retryTimes);
        $this->assertSame(200, $config->retryDelay);
        $this->assertFalse($config->sandbox);
    }

    public function test_it_trims_the_api_key_and_sender_id(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig([
            'api_key' => '  test-api-key  ',
            'sender_id' => '  UGSMS  ',
        ]));

        $this->assertSame('test-api-key', $config->apiKey);
        $this->assertSame('UGSMS', $config->senderId);
    }

    public function test_a_blank_sender_id_becomes_null(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig(['sender_id' => '   ']));

        $this->assertNull($config->senderId);
    }

    public function test_a_missing_api_key_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray(['api_key' => '']);
    }

    public function test_a_whitespace_api_key_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray(['api_key' => '   ']);
    }

    public function test_a_relative_base_url_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig(['base_url' => 'not-a-url']));
    }

    public function test_a_non_http_base_url_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig(['base_url' => 'ftp://example.com/api/v2']));
    }

    public function test_a_base_url_with_a_query_string_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig([
            'base_url' => 'https://example.com/api/v2?token=secret',
        ]));
    }

    public function test_a_non_positive_timeout_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig(['timeout' => 0]));
    }

    public function test_a_non_positive_connect_timeout_is_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig(['connect_timeout' => -5]));
    }

    public function test_negative_retry_values_are_rejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        UgSmsConfig::fromArray($this->validConfig([
            'retry' => ['times' => -1, 'delay' => 200],
        ]));
    }

    public function test_it_normalises_boolean_sandbox_values(): void
    {
        foreach ([
            ['value' => true, 'expected' => true],
            ['value' => false, 'expected' => false],
            ['value' => 'true', 'expected' => true],
            ['value' => 'false', 'expected' => false],
            ['value' => '1', 'expected' => true],
            ['value' => '0', 'expected' => false],
        ] as $case) {
            $config = UgSmsConfig::fromArray($this->validConfig(['sandbox' => $case['value']]));

            $this->assertSame($case['expected'], $config->sandbox);
        }
    }

    public function test_it_derives_the_sandbox_base_url(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig());

        $this->assertSame('https://www.ugsms.com/api/v2/sandbox', $config->sandboxBaseUrl());
    }

    public function test_it_does_not_duplicate_an_existing_sandbox_suffix(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig([
            'base_url' => 'https://www.ugsms.com/api/v2/sandbox',
        ]));

        $this->assertSame('https://www.ugsms.com/api/v2/sandbox', $config->sandboxBaseUrl());
    }

    public function test_it_trims_trailing_slashes_from_the_base_url(): void
    {
        $config = UgSmsConfig::fromArray($this->validConfig([
            'base_url' => 'https://example.test/api/v2/',
        ]));

        $this->assertSame('https://example.test/api/v2', $config->baseUrl);
        $this->assertSame('https://example.test/api/v2/sandbox', $config->sandboxBaseUrl());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validConfig(array $overrides = []): array
    {
        return array_replace([
            'api_key' => 'test-api-key',
            'base_url' => 'https://www.ugsms.com/api/v2',
            'sender_id' => 'UGSMS',
            'sandbox' => false,
            'timeout' => 30,
            'connect_timeout' => 10,
            'retry' => [
                'times' => 2,
                'delay' => 200,
            ],
        ], $overrides);
    }
}
