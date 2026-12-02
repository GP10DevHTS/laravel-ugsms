<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\DTOs\BulkSmsResponse;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class BulkSmsTest extends TestCase
{
    private const BULK_URL = 'https://www.ugsms.com/api/v2/sms/send/bulk';

    public function test_it_sends_personalized_bulk_messages(): void
    {
        $this->configureUgSms(['sender_id' => 'UGSMS']);

        Http::fake([
            self::BULK_URL => Http::response([
                'success' => true,
                'message' => 'Bulk messages processed successfully',
                'data' => [
                    'summary' => [
                        'total_messages' => 3,
                        'successful' => 3,
                        'failed' => 0,
                        'total_contacts' => 3,
                        'total_cost' => 140.0,
                        'current_balance' => 1860.0,
                        'api_version' => 'v2',
                        'timestamp' => '2024-01-01T12:00:00Z',
                    ],
                    'successful_messages' => [
                        ['index' => 0, 'number' => '0702913454', 'number_of_messages' => 1, 'cost' => 35.0],
                        ['index' => 1, 'number' => '0776913451', 'number_of_messages' => 2, 'cost' => 70.0],
                        ['index' => 2, 'number' => '0755913452', 'number_of_messages' => 1, 'cost' => 35.0],
                    ],
                    'failed_messages' => null,
                ],
            ]),
        ]);

        $response = $this->ugSms()->bulk(
            messages: [
                ['number' => '256702913454', 'message_body' => 'Hello John!'],
                ['number' => '256776913451', 'message_body' => 'Hello Jane!'],
                ['number' => '256755913452', 'message_body' => 'Hello Robert!'],
            ],
            reference: 'CAMPAIGN-001',
            idempotencyKey: 'BATCH-001',
        );

        $this->assertInstanceOf(BulkSmsResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame('Bulk messages processed successfully', $response->message());
        $this->assertSame(3, $response->totalMessages());
        $this->assertSame(3, $response->successfulCount());
        $this->assertSame(0, $response->failedCount());
        $this->assertSame(3, $response->totalContacts());
        $this->assertSame(140.0, $response->totalCost());
        $this->assertSame(1860.0, $response->currentBalance());
        $this->assertSame('v2', $response->apiVersion());
        $this->assertCount(3, $response->successfulMessages());
        $this->assertSame([], $response->failedMessages());
        $this->assertFalse($response->hasFailures());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::BULK_URL
                && $request->method() === 'POST'
                && $request->hasHeader('X-API-Key', 'test-api-key')
                && $request->hasHeader('Idempotency-Key', 'BATCH-001')
                && $request['sender_id'] === 'UGSMS'
                && $request['reference'] === 'CAMPAIGN-001'
                && $request['messages'] === [
                    ['number' => '256702913454', 'message_body' => 'Hello John!'],
                    ['number' => '256776913451', 'message_body' => 'Hello Jane!'],
                    ['number' => '256755913452', 'message_body' => 'Hello Robert!'],
                ];
        });
    }

    public function test_it_parses_a_partial_bulk_failure(): void
    {
        Http::fake([
            self::BULK_URL => Http::response([
                'success' => false,
                'message' => 'Bulk message processing failed',
                'data' => [
                    'summary' => [
                        'total_messages' => 3,
                        'successful' => 2,
                        'failed' => 1,
                        'total_contacts' => 2,
                        'total_cost' => 105.0,
                        'current_balance' => 895.0,
                        'api_version' => 'v2',
                        'timestamp' => '2024-01-01T12:00:00Z',
                    ],
                    'successful_messages' => [
                        ['index' => 0, 'number' => '0702913454', 'number_of_messages' => 1, 'cost' => 35.0],
                        ['index' => 2, 'number' => '0755913452', 'number_of_messages' => 2, 'cost' => 70.0],
                    ],
                    'failed_messages' => [
                        ['index' => 1, 'number' => '0776913451', 'error' => 'Invalid phone number format'],
                    ],
                ],
            ]),
        ]);

        $response = $this->ugSms()->bulk([
            ['number' => '0702913454', 'message_body' => 'Hello John!'],
            ['number' => '0776913451', 'message_body' => 'Hello Jane!'],
            ['number' => '0755913452', 'message_body' => 'Hello Robert!'],
        ]);

        $this->assertFalse($response->successful());
        $this->assertTrue($response->failed());
        $this->assertTrue($response->hasFailures());
        $this->assertSame(2, $response->successfulCount());
        $this->assertSame(1, $response->failedCount());
        $this->assertCount(1, $response->failedMessages());
        $this->assertSame(
            'Invalid phone number format',
            $response->failedMessages()[0]['error']
        );
    }

    public function test_it_omits_optional_fields_when_not_supplied(): void
    {
        Http::fake([self::BULK_URL => Http::response(['success' => true, 'data' => []])]);

        $this->ugSms()->bulk([
            ['number' => '256702913454', 'message_body' => 'Hello.'],
        ]);

        Http::assertSent(function (Request $request): bool {
            return ! isset($request['sender_id'])
                && ! isset($request['reference'])
                && ! $request->hasHeader('Idempotency-Key');
        });
    }

    public function test_it_rejects_an_empty_messages_array(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->bulk([]);
    }

    public function test_it_rejects_a_message_missing_a_number(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->bulk([
            ['message_body' => 'Hello.'],
        ]);
    }

    public function test_it_rejects_a_message_missing_a_body(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->bulk([
            ['number' => '256702913454'],
        ]);
    }

    public function test_it_rejects_a_message_with_an_empty_body(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->bulk([
            ['number' => '256702913454', 'message_body' => '   '],
        ]);
    }
}
