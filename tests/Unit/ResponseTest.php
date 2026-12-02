<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Unit;

use GP10DevHTS\UgSms\DTOs\ApiResponse;
use GP10DevHTS\UgSms\DTOs\BalanceResponse;
use GP10DevHTS\UgSms\DTOs\BulkSmsResponse;
use GP10DevHTS\UgSms\DTOs\PaymentResponse;
use GP10DevHTS\UgSms\DTOs\SmsResponse;
use GP10DevHTS\UgSms\DTOs\UsageResponse;
use GP10DevHTS\UgSms\Enums\MessageStatus;
use GP10DevHTS\UgSms\Enums\PaymentStatus;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function test_sms_response_parses_documented_fields(): void
    {
        $response = new SmsResponse(new ApiResponse([
            'success' => true,
            'message' => 'Sent',
            'data' => [
                'recipients' => 2,
                'number_of_messages' => 2,
                'estimated_cost' => 70,
                'remaining_balance' => 930,
                'api_version' => 'v2',
                'status' => 'accepted',
                'transaction_id' => 'ORDER-12345',
                'timestamp' => '2026-07-28T18:00:00Z',
            ],
        ], 200));

        $this->assertTrue($response->successful());
        $this->assertSame('ORDER-12345', $response->transactionId());
        $this->assertSame(MessageStatus::Accepted, $response->statusEnum());
        $this->assertSame(2, $response->recipients());
        $this->assertSame(70.0, $response->estimatedCost());
        $this->assertSame(200, $response->httpStatus());
        $this->assertSame('Sent', $response->toArray()['message']);
    }

    public function test_unknown_message_statuses_return_null(): void
    {
        $response = new SmsResponse(new ApiResponse([
            'success' => true,
            'data' => ['status' => 'queued-for-provider'],
        ], 200));

        $this->assertSame('queued-for-provider', $response->status());
        $this->assertNull($response->statusEnum());
    }

    public function test_bulk_response_handles_a_null_failed_messages_field(): void
    {
        $response = new BulkSmsResponse(new ApiResponse([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_messages' => 2,
                    'successful' => 2,
                    'failed' => 0,
                    'total_contacts' => 2,
                    'total_cost' => 70,
                    'current_balance' => 930,
                ],
                'successful_messages' => [
                    ['index' => 0, 'number' => '0702913454'],
                ],
                'failed_messages' => null,
            ],
        ], 200));

        $this->assertSame([], $response->failedMessages());
        $this->assertFalse($response->hasFailures());
        $this->assertSame(2, $response->totalMessages());
        $this->assertSame(70.0, $response->totalCost());
    }

    public function test_payment_response_exposes_the_top_level_payment_object(): void
    {
        $response = new PaymentResponse(new ApiResponse([
            'success' => true,
            'message' => 'Payment initiated.',
            'payment' => [
                'amount' => '5000.00',
                'status' => 'successful',
                'transaction_id' => 'TXT_1782111378',
                'phone_number' => '0702913454',
                'paid_at' => '2026-06-26 14:20:00',
                'message' => 'Payment completed successfully',
            ],
        ], 200));

        $this->assertSame(5000.0, $response->amount());
        $this->assertSame(PaymentStatus::Successful, $response->statusEnum());
        $this->assertSame('TXT_1782111378', $response->transactionId());
        $this->assertSame('2026-06-26 14:20:00', $response->paidAt());
        $this->assertSame('Payment completed successfully', $response->paymentMessage());
        $this->assertSame($response->payment(), $response->data());
    }

    public function test_unknown_payment_statuses_return_null(): void
    {
        $response = new PaymentResponse(new ApiResponse([
            'success' => true,
            'payment' => ['status' => 'cancelled'],
        ], 200));

        $this->assertNull($response->statusEnum());
    }

    public function test_balance_response_exposes_sandbox_fields(): void
    {
        $response = new BalanceResponse(new ApiResponse([
            'success' => true,
            'data' => [
                'balance' => 5000,
                'currency' => 'UGX',
                'price_per_sms' => 30,
                'api_version' => 'v2',
            ],
            'sandbox' => true,
            'note' => 'Sandbox balance',
        ], 200));

        $this->assertTrue($response->isSandbox());
        $this->assertSame(5000.0, $response->balance());
        $this->assertSame(30.0, $response->pricePerSms());
        $this->assertSame('Sandbox balance', $response->note());
    }

    public function test_usage_response_parses_documented_fields(): void
    {
        $response = new UsageResponse(new ApiResponse([
            'success' => true,
            'data' => [
                'user_id' => 12345,
                'account_balance' => 1860,
                'message_price_per_segment' => 35,
                'api_version' => 'v2',
                'timestamp' => '2024-01-01T12:35:20Z',
            ],
        ], 200));

        $this->assertSame(12345, $response->userId());
        $this->assertSame(1860.0, $response->accountBalance());
        $this->assertSame(35.0, $response->messagePricePerSegment());
    }

    public function test_missing_or_null_data_is_handled_gracefully(): void
    {
        $response = new SmsResponse(new ApiResponse([
            'success' => true,
            'data' => null,
        ], 200));

        $this->assertSame([], $response->data());
        $this->assertNull($response->transactionId());
        $this->assertNull($response->recipients());
        $this->assertNull($response->estimatedCost());
    }
}
