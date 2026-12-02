<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\Exceptions\SandboxNotSupportedException;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class SandboxTest extends TestCase
{
    private const SANDBOX_BASE = 'https://www.ugsms.com/api/v2/sandbox';

    public function test_it_sends_sms_through_the_documented_sandbox_endpoint(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        Http::fake([
            self::SANDBOX_BASE.'/sms/send' => Http::response([
                'success' => true,
                'message' => 'Sandbox: Message simulated successfully. No SMS was sent and no balance was deducted.',
                'data' => [
                    'recipients' => 2,
                    'number_of_messages' => 1,
                    'estimated_cost' => 60,
                    'remaining_balance' => 5000,
                    'api_version' => 'v2',
                    'status' => 'sandbox',
                    'timestamp' => '2026-03-01T10:00:00.000000Z',
                ],
                'sandbox' => true,
                'note' => 'Switch /sandbox/sms/send to /sms/send to go live',
            ]),
        ]);

        $response = $this->ugSms()->send(
            to: ['0702913454', '0776913451'],
            message: 'Hello from UGSMS Sandbox!',
        );

        $this->assertTrue($response->successful());
        $this->assertTrue($response->isSandbox());
        $this->assertSame('sandbox', $response->status());
        $this->assertSame('Switch /sandbox/sms/send to /sms/send to go live', $response->note());
        $this->assertSame(2, $response->recipients());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::SANDBOX_BASE.'/sms/send'
                && $request->hasHeader('X-API-Key', 'test-api-key');
        });
    }

    public function test_it_sends_bulk_sms_through_the_documented_sandbox_endpoint(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        Http::fake([
            self::SANDBOX_BASE.'/sms/send/bulk' => Http::response([
                'success' => true,
                'message' => 'Bulk messages processed successfully',
                'data' => [
                    'summary' => ['total_messages' => 2, 'successful' => 2, 'failed' => 0],
                    'successful_messages' => [],
                    'failed_messages' => null,
                ],
                'sandbox' => true,
            ]),
        ]);

        $response = $this->ugSms()->bulk([
            ['number' => '0702913454', 'message_body' => 'Hello John!'],
            ['number' => '0776913451', 'message_body' => 'Hello Jane!'],
        ]);

        $this->assertTrue($response->isSandbox());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::SANDBOX_BASE.'/sms/send/bulk';
        });
    }

    public function test_it_retrieves_balance_through_the_documented_sandbox_endpoint(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        Http::fake([
            self::SANDBOX_BASE.'/account/balance' => Http::response([
                'success' => true,
                'data' => [
                    'balance' => 5000,
                    'currency' => 'UGX',
                    'price_per_sms' => 30,
                    'api_version' => 'v2',
                ],
                'sandbox' => true,
                'note' => 'This is the same balance as your live account',
            ]),
        ]);

        $response = $this->ugSms()->account()->balance();

        $this->assertTrue($response->isSandbox());
        $this->assertSame(5000.0, $response->balance());
        $this->assertSame(30.0, $response->pricePerSms());
        $this->assertSame('v2', $response->apiVersion());

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && $request->url() === self::SANDBOX_BASE.'/account/balance';
        });
    }

    public function test_it_rejects_usage_in_sandbox_mode_because_no_sandbox_endpoint_is_documented(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        try {
            $this->ugSms()->account()->usage();
            $this->fail('Expected a SandboxNotSupportedException.');
        } catch (SandboxNotSupportedException $exception) {
            $this->assertStringContainsString('usage', $exception->getMessage());
            Http::assertNothingSent();
        }
    }

    public function test_it_rejects_status_lookups_in_sandbox_mode_because_no_sandbox_endpoint_is_documented(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        $this->expectException(SandboxNotSupportedException::class);

        $this->ugSms()->status('ORDER-84721-SMS-01');
    }

    public function test_it_rejects_payments_in_sandbox_mode_because_no_sandbox_endpoint_is_documented(): void
    {
        $this->configureUgSms(['sandbox' => true]);

        $this->expectException(SandboxNotSupportedException::class);

        $this->ugSms()->payments()->create(amount: 5000, phoneNumber: '0702913454');
    }

    public function test_it_derives_the_sandbox_url_from_a_custom_base_url(): void
    {
        $this->configureUgSms([
            'sandbox' => true,
            'base_url' => 'https://example.test/api/v2/',
        ]);

        Http::fake([
            'https://example.test/api/v2/sandbox/sms/send' => Http::response([
                'success' => true,
                'data' => ['status' => 'sandbox'],
                'sandbox' => true,
            ]),
        ]);

        $response = $this->ugSms()->send(to: '0702913454', message: 'Hello.');

        $this->assertTrue($response->isSandbox());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://example.test/api/v2/sandbox/sms/send';
        });
    }
}
