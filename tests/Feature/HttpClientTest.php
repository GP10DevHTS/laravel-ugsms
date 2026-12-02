<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\DTOs\ApiResponse;
use GP10DevHTS\UgSms\Exceptions\ApiException;
use GP10DevHTS\UgSms\Exceptions\AuthenticationException;
use GP10DevHTS\UgSms\Exceptions\ConflictException;
use GP10DevHTS\UgSms\Exceptions\ConnectionException;
use GP10DevHTS\UgSms\Exceptions\RateLimitException;
use GP10DevHTS\UgSms\Exceptions\ServerException;
use GP10DevHTS\UgSms\Exceptions\UnexpectedResponseException;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException as LaravelConnectionException;
use Illuminate\Support\Facades\Http;

final class HttpClientTest extends TestCase
{
    private const SEND_URL = 'https://www.ugsms.com/api/v2/sms/send';

    private const BALANCE_URL = 'https://www.ugsms.com/api/v2/account/balance';

    public function test_the_low_level_client_is_resolvable_and_returns_a_parsed_api_response(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response([
                'success' => true,
                'data' => ['balance' => 1234, 'currency' => 'UGX'],
            ]),
        ]);

        $client = $this->app->make(UgSmsClientInterface::class);
        $response = $client->get('account/balance', sandboxable: true);

        $this->assertInstanceOf(ApiResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame(200, $response->httpStatus());
        $this->assertSame(1234, $response->data()['balance']);
        $this->assertFalse($response->isSandbox());
    }

    public function test_authentication_failures_are_mapped_and_api_keys_are_redacted(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response([
                'success' => false,
                'message' => 'Invalid API key: test-api-key',
            ], 401),
        ]);

        try {
            $this->ugSms()->account()->balance();
            $this->fail('Expected an AuthenticationException.');
        } catch (AuthenticationException $exception) {
            $this->assertSame(401, $exception->httpStatus());
            $this->assertStringContainsString('[redacted]', $exception->getMessage());
            $this->assertStringNotContainsString('test-api-key', $exception->getMessage());
            $this->assertStringNotContainsString('test-api-key', (string) $exception->apiMessage());
        }
    }

    public function test_validation_errors_are_mapped(): void
    {
        Http::fake([
            self::SEND_URL => Http::response([
                'success' => false,
                'message' => 'Invalid phone number format',
                'errors' => ['numbers' => ['Invalid phone number format']],
            ], 400),
        ]);

        try {
            $this->ugSms()->send(to: 'invalid', message: 'Hello.');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertSame(400, $exception->httpStatus());
            $this->assertSame(['numbers' => ['Invalid phone number format']], $exception->errors());
        }
    }

    public function test_conflicts_are_mapped(): void
    {
        Http::fake([
            self::SEND_URL => Http::response([
                'success' => false,
                'message' => 'Transaction ID already used with different content.',
            ], 409),
        ]);

        $this->expectException(ConflictException::class);

        $this->ugSms()->send(
            to: '256702913454',
            message: 'Different message.',
            transactionId: 'ORDER-84721-SMS-01',
        );
    }

    public function test_rate_limits_are_mapped_with_the_retry_after_header(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response([
                'success' => false,
                'message' => 'Too many requests.',
            ], 429, ['Retry-After' => '30']),
        ]);

        try {
            $this->ugSms()->account()->balance();
            $this->fail('Expected a RateLimitException.');
        } catch (RateLimitException $exception) {
            $this->assertSame(429, $exception->httpStatus());
            $this->assertSame(30, $exception->retryAfter());
        }
    }

    public function test_server_errors_are_mapped(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response(['success' => false, 'message' => 'Internal error'], 500),
        ]);

        $this->expectException(ServerException::class);

        $this->ugSms()->account()->balance();
    }

    public function test_other_http_errors_are_mapped_to_the_generic_api_exception(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response(['success' => false, 'message' => 'Teapot'], 418),
        ]);

        try {
            $this->ugSms()->account()->balance();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $exception) {
            $this->assertSame(418, $exception->httpStatus());
        }
    }

    public function test_invalid_json_responses_raise_an_unexpected_response_exception(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response('not valid json', 200, ['Content-Type' => 'application/json']),
        ]);

        $this->expectException(UnexpectedResponseException::class);

        $this->ugSms()->account()->balance();
    }

    public function test_connection_failures_are_wrapped(): void
    {
        Http::fake(function (): never {
            throw new LaravelConnectionException('cURL error 7: connection refused');
        });

        try {
            $this->ugSms()->send(to: '256702913454', message: 'Hello.');
            $this->fail('Expected a ConnectionException.');
        } catch (ConnectionException $exception) {
            $this->assertInstanceOf(LaravelConnectionException::class, $exception->getPrevious());
            $this->assertStringNotContainsString('test-api-key', $exception->getMessage());
        }
    }

    public function test_post_requests_are_never_retried(): void
    {
        $this->configureUgSms([
            'retry' => ['times' => 2, 'delay' => 0],
        ]);

        Http::fake([
            self::SEND_URL => Http::response(['success' => false, 'message' => 'Server error'], 500),
        ]);

        try {
            $this->ugSms()->send(to: '256702913454', message: 'Hello.');
            $this->fail('Expected a ServerException.');
        } catch (ServerException) {
            Http::assertSentCount(1);
        }
    }

    public function test_get_requests_can_be_retried_when_enabled(): void
    {
        $this->configureUgSms([
            'retry' => ['times' => 2, 'delay' => 0],
        ]);

        Http::fake([
            self::BALANCE_URL => Http::sequence()
                ->push(['success' => false, 'message' => 'Temporary failure'], 500)
                ->push(['success' => true, 'data' => ['balance' => 1000, 'currency' => 'UGX']], 200),
        ]);

        $response = $this->ugSms()->account()->balance();

        $this->assertTrue($response->successful());
        $this->assertSame(1000.0, $response->balance());
        Http::assertSentCount(2);
    }

    public function test_get_requests_are_not_retried_by_default(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response(['success' => false, 'message' => 'Server error'], 500),
        ]);

        try {
            $this->ugSms()->account()->balance();
            $this->fail('Expected a ServerException.');
        } catch (ServerException) {
            Http::assertSentCount(1);
        }
    }
}
