<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\DTOs\SmsResponse;
use GP10DevHTS\UgSms\Enums\MessageStatus;
use GP10DevHTS\UgSms\Exceptions\InsufficientBalanceException;
use GP10DevHTS\UgSms\Exceptions\NotFoundException;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Facades\UgSms as UgSmsFacade;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

final class SmsTest extends TestCase
{
    private const SEND_URL = 'https://www.ugsms.com/api/v2/sms/send';

    public function test_it_sends_an_sms_to_a_single_recipient(): void
    {
        Http::fake([
            self::SEND_URL => Http::response([
                'success' => true,
                'message' => 'Message sent successfully via v2 API',
                'data' => [
                    'recipients' => 1,
                    'number_of_messages' => 1,
                    'estimated_cost' => 35,
                    'remaining_balance' => 965,
                    'api_version' => 'v2',
                    'status' => 'pending',
                    'transaction_id' => 'ORDER-84721-SMS-01',
                    'timestamp' => '2026-07-28T18:00:00Z',
                ],
            ]),
        ]);

        $response = $this->ugSms()->send(
            to: '256702913454',
            message: 'Your appointment has been confirmed.',
            transactionId: 'ORDER-84721-SMS-01',
        );

        $this->assertInstanceOf(SmsResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertFalse($response->failed());
        $this->assertSame('Message sent successfully via v2 API', $response->message());
        $this->assertSame('ORDER-84721-SMS-01', $response->transactionId());
        $this->assertSame('pending', $response->status());
        $this->assertSame(MessageStatus::Pending, $response->statusEnum());
        $this->assertSame(1, $response->recipients());
        $this->assertSame(1, $response->numberOfMessages());
        $this->assertSame(35.0, $response->estimatedCost());
        $this->assertSame(965.0, $response->remainingBalance());
        $this->assertSame('v2', $response->apiVersion());
        $this->assertNull($response->messageId());
        $this->assertFalse($response->isDuplicate());
        $this->assertFalse($response->isSandbox());
        $this->assertSame(200, $response->httpStatus());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::SEND_URL
                && $request->method() === 'POST'
                && $request->hasHeader('X-API-Key', 'test-api-key')
                && $request['numbers'] === '256702913454'
                && $request['message_body'] === 'Your appointment has been confirmed.'
                && $request['transaction_id'] === 'ORDER-84721-SMS-01'
                && ! isset($request['sender_id'])
                && ! isset($request['api_key'])
                && ! str_contains($request->url(), 'test-api-key');
        });
    }

    public function test_it_joins_multiple_recipients_into_a_comma_separated_string(): void
    {
        Http::fake([self::SEND_URL => Http::response($this->successfulSendPayload())]);

        $this->ugSms()->send(
            to: ['256702913454', ' 256776913451 ', '256702913454'],
            message: 'Your account has been updated.',
        );

        Http::assertSent(function (Request $request): bool {
            return $request['numbers'] === '256702913454,256776913451,256702913454';
        });
    }

    public function test_it_accepts_a_comma_separated_recipient_string_with_spaces(): void
    {
        Http::fake([self::SEND_URL => Http::response($this->successfulSendPayload())]);

        $this->ugSms()->send(
            to: '256702913454, 256776913451,',
            message: 'Hello.',
        );

        Http::assertSent(function (Request $request): bool {
            return $request['numbers'] === '256702913454,256776913451';
        });
    }

    public function test_it_uses_the_configured_sender_id(): void
    {
        $this->configureUgSms(['sender_id' => 'UGSMS']);

        Http::fake([self::SEND_URL => Http::response($this->successfulSendPayload())]);

        $this->ugSms()->send(to: '256702913454', message: 'Hello.');

        Http::assertSent(function (Request $request): bool {
            return $request['sender_id'] === 'UGSMS';
        });
    }

    public function test_a_per_call_sender_id_overrides_the_configured_sender_id(): void
    {
        $this->configureUgSms(['sender_id' => 'UGSMS']);

        Http::fake([self::SEND_URL => Http::response($this->successfulSendPayload())]);

        $this->ugSms()->send(to: '256702913454', message: 'Hello.', senderId: 'CLINIC');

        Http::assertSent(function (Request $request): bool {
            return $request['sender_id'] === 'CLINIC';
        });
    }

    public function test_it_parses_duplicate_protected_responses(): void
    {
        Http::fake([
            self::SEND_URL => Http::response([
                'success' => true,
                'duplicate' => true,
                'message' => 'This transaction was already accepted; the SMS was not resent.',
                'data' => [
                    'transaction_id' => 'ORDER-84721-SMS-01',
                    'message_id' => '1c3e82c2-b81b-4cab-86e3-92ac53e8053b',
                    'status' => 'sent',
                    'response_message' => 'Message submitted successfully',
                ],
            ]),
        ]);

        $response = $this->ugSms()->send(
            to: '256702913454',
            message: 'Your appointment has been confirmed.',
            transactionId: 'ORDER-84721-SMS-01',
        );

        $this->assertTrue($response->isDuplicate());
        $this->assertSame('ORDER-84721-SMS-01', $response->transactionId());
        $this->assertSame('1c3e82c2-b81b-4cab-86e3-92ac53e8053b', $response->messageId());
        $this->assertSame(MessageStatus::Sent, $response->statusEnum());
        $this->assertSame('Message submitted successfully', $response->responseMessage());
    }

    public function test_it_can_be_resolved_through_the_facade(): void
    {
        Http::fake([self::SEND_URL => Http::response($this->successfulSendPayload())]);

        $response = UgSmsFacade::send(
            to: '256702913454',
            message: 'Facade message.',
        );

        $this->assertTrue($response->successful());
    }

    public function test_it_rejects_an_empty_message_before_sending(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->send(to: '256702913454', message: '   ');
    }

    public function test_it_rejects_empty_recipients_before_sending(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->send(to: [], message: 'Hello.');
    }

    public function test_it_rejects_a_sender_id_longer_than_eleven_characters(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->send(to: '256702913454', message: 'Hello.', senderId: 'TOO-LONG-SENDER');
    }

    #[DataProvider('invalidTransactionIds')]
    public function test_it_rejects_invalid_transaction_ids(string $transactionId): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->send(
            to: '256702913454',
            message: 'Hello.',
            transactionId: $transactionId,
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidTransactionIds(): array
    {
        return [
            'too short' => ['SHORT'],
            'spaces' => ['ORDER 84721 SMS 01'],
            'slashes' => ['ORDER/84721/SMS/01'],
            'too long' => [str_repeat('A', 129)],
            'empty' => [''],
        ];
    }

    public function test_it_throws_a_specific_exception_for_insufficient_balance(): void
    {
        Http::fake([
            self::SEND_URL => Http::response([
                'success' => false,
                'message' => 'Insufficient balance to send this message.',
            ], 402),
        ]);

        try {
            $this->ugSms()->send(to: '256702913454', message: 'Hello.');
            $this->fail('Expected an InsufficientBalanceException.');
        } catch (InsufficientBalanceException $exception) {
            $this->assertSame(402, $exception->httpStatus());
            $this->assertSame('Insufficient balance to send this message.', $exception->apiMessage());
            $this->assertStringContainsString('HTTP 402', $exception->getMessage());
        }
    }

    public function test_it_fetches_a_transaction_status_and_encodes_the_id(): void
    {
        Http::fake([
            'https://www.ugsms.com/api/v2/sms/status/ORDER%3A84721' => Http::response([
                'success' => true,
                'data' => [
                    'transaction_id' => 'ORDER:84721',
                    'message_id' => '1c3e82c2-b81b-4cab-86e3-92ac53e8053b',
                    'status' => 'sent',
                    'response_message' => 'Message submitted successfully',
                ],
            ]),
        ]);

        $response = $this->ugSms()->status('ORDER:84721');

        $this->assertTrue($response->successful());
        $this->assertSame('ORDER:84721', $response->transactionId());
        $this->assertSame(MessageStatus::Sent, $response->statusEnum());

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && $request->url() === 'https://www.ugsms.com/api/v2/sms/status/ORDER%3A84721'
                && $request->hasHeader('X-API-Key', 'test-api-key');
        });
    }

    public function test_a_missing_transaction_throws_a_not_found_exception(): void
    {
        Http::fake([
            'https://www.ugsms.com/api/v2/sms/status/UNKNOWN-123' => Http::response([
                'success' => false,
                'message' => 'Transaction not found.',
            ], 404),
        ]);

        $this->expectException(NotFoundException::class);

        $this->ugSms()->status('UNKNOWN-123');
    }

    public function test_it_rejects_an_empty_status_transaction_id(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->status('   ');
    }

    /**
     * @return array<string, mixed>
     */
    private function successfulSendPayload(): array
    {
        return [
            'success' => true,
            'message' => 'Message sent successfully via v2 API',
            'data' => [
                'recipients' => 1,
                'number_of_messages' => 1,
                'estimated_cost' => 35,
                'remaining_balance' => 965,
                'api_version' => 'v2',
                'status' => 'pending',
                'transaction_id' => 'ORDER-84721-SMS-01',
                'timestamp' => '2026-07-28T18:00:00Z',
            ],
        ];
    }
}
