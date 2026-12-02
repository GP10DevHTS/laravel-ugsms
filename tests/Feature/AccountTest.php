<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\DTOs\BalanceResponse;
use GP10DevHTS\UgSms\DTOs\UsageResponse;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class AccountTest extends TestCase
{
    private const BALANCE_URL = 'https://www.ugsms.com/api/v2/account/balance';

    private const USAGE_URL = 'https://www.ugsms.com/api/v2/account/usage';

    public function test_it_retrieves_the_account_balance(): void
    {
        Http::fake([
            self::BALANCE_URL => Http::response([
                'success' => true,
                'data' => [
                    'balance' => 1000.50,
                    'currency' => 'UGX',
                    'api_key' => 'abcd1234...xyz9',
                    'api_key_expires' => '2024-12-31T23:59:59Z',
                    'last_api_used' => '2024-01-01T12:30:45Z',
                ],
            ]),
        ]);

        $response = $this->ugSms()->account()->balance();

        $this->assertInstanceOf(BalanceResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame(1000.50, $response->balance());
        $this->assertSame('UGX', $response->currency());
        $this->assertSame('abcd1234...xyz9', $response->apiKey());
        $this->assertSame('2024-12-31T23:59:59Z', $response->apiKeyExpires());
        $this->assertSame('2024-01-01T12:30:45Z', $response->lastApiUsed());
        $this->assertNull($response->pricePerSms());
        $this->assertNull($response->apiVersion());
        $this->assertFalse($response->isSandbox());

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && $request->url() === self::BALANCE_URL
                && $request->hasHeader('X-API-Key', 'test-api-key');
        });
    }

    public function test_it_retrieves_account_usage(): void
    {
        Http::fake([
            self::USAGE_URL => Http::response([
                'success' => true,
                'data' => [
                    'user_id' => 12345,
                    'account_balance' => 1860.0,
                    'message_price_per_segment' => 35.0,
                    'api_version' => 'v2',
                    'timestamp' => '2024-01-01T12:35:20Z',
                ],
            ]),
        ]);

        $response = $this->ugSms()->account()->usage();

        $this->assertInstanceOf(UsageResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame(12345, $response->userId());
        $this->assertSame(1860.0, $response->accountBalance());
        $this->assertSame(35.0, $response->messagePricePerSegment());
        $this->assertSame('v2', $response->apiVersion());
        $this->assertSame('2024-01-01T12:35:20Z', $response->timestamp());

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && $request->url() === self::USAGE_URL
                && $request->hasHeader('X-API-Key', 'test-api-key');
        });
    }
}
