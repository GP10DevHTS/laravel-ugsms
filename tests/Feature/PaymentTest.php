<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\DTOs\PaymentResponse;
use GP10DevHTS\UgSms\Enums\PaymentStatus;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class PaymentTest extends TestCase
{
    private const PAYMENTS_URL = 'https://www.ugsms.com/api/v2/payments';

    public function test_it_initiates_a_mobile_money_payment(): void
    {
        Http::fake([
            self::PAYMENTS_URL => Http::response([
                'success' => true,
                'message' => 'Payment initiated successfully. Please check your phone and enter your PIN to complete the payment.',
                'payment' => [
                    'amount' => '5000.00',
                    'status' => 'pending',
                    'transaction_id' => 'TXT_1782111378',
                    'phone_number' => '0702913454',
                    'created_at' => '2026-06-26 13:16:24',
                    'message' => null,
                ],
            ]),
        ]);

        $response = $this->ugSms()->payments()->create(
            amount: 5000,
            phoneNumber: '256702913454',
            callbackUrl: 'https://example.com/ugsms/payment-callback',
        );

        $this->assertInstanceOf(PaymentResponse::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame(
            'Payment initiated successfully. Please check your phone and enter your PIN to complete the payment.',
            $response->message()
        );
        $this->assertSame(5000.0, $response->amount());
        $this->assertSame('pending', $response->status());
        $this->assertSame(PaymentStatus::Pending, $response->statusEnum());
        $this->assertSame('TXT_1782111378', $response->transactionId());
        $this->assertSame('0702913454', $response->phoneNumber());
        $this->assertSame('2026-06-26 13:16:24', $response->createdAt());
        $this->assertNull($response->paidAt());
        $this->assertNull($response->paymentMessage());
        $this->assertSame('5000.00', $response->payment()['amount']);
        $this->assertSame($response->payment(), $response->data());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === self::PAYMENTS_URL
                && $request->method() === 'POST'
                && $request->hasHeader('X-API-Key', 'test-api-key')
                && $request['amount'] === 5000
                && $request['phone_number'] === '256702913454'
                && $request['callback_url'] === 'https://example.com/ugsms/payment-callback';
        });
    }

    public function test_it_omits_the_callback_url_when_not_supplied(): void
    {
        Http::fake([
            self::PAYMENTS_URL => Http::response([
                'success' => true,
                'payment' => ['amount' => '5000.00', 'status' => 'pending'],
            ]),
        ]);

        $this->ugSms()->payments()->create(amount: 5000.0, phoneNumber: '0702913454');

        Http::assertSent(function (Request $request): bool {
            return ! isset($request['callback_url']);
        });
    }

    public function test_it_rejects_an_amount_below_the_documented_minimum(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->payments()->create(amount: 4999, phoneNumber: '0702913454');
    }

    public function test_it_rejects_a_non_finite_amount(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->payments()->create(amount: INF, phoneNumber: '0702913454');
    }

    public function test_it_rejects_an_empty_phone_number(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->payments()->create(amount: 5000, phoneNumber: '   ');
    }

    public function test_it_rejects_an_invalid_callback_url(): void
    {
        $this->expectException(ValidationException::class);

        $this->ugSms()->payments()->create(
            amount: 5000,
            phoneNumber: '0702913454',
            callbackUrl: 'ftp://example.com/callback',
        );
    }
}
