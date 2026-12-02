<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms;

use GP10DevHTS\UgSms\DTOs\BulkSmsResponse;
use GP10DevHTS\UgSms\DTOs\SmsResponse;
use GP10DevHTS\UgSms\Services\AccountService;
use GP10DevHTS\UgSms\Services\PaymentService;
use GP10DevHTS\UgSms\Services\SmsService;

/**
 * Public entry point for the UGSMS API v2 package.
 */
final class UgSms
{
    public function __construct(
        private readonly SmsService $sms,
        private readonly AccountService $account,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * Send the same message to one or more recipients.
     *
     * @param  string|array<int, string|int>  $to
     * @param  string|null  $transactionId  Your idempotency key, 8-128 characters.
     */
    public function send(
        string|array $to,
        string $message,
        ?string $senderId = null,
        ?string $transactionId = null,
    ): SmsResponse {
        return $this->sms->send($to, $message, $senderId, $transactionId);
    }

    /**
     * Send personalized messages to multiple recipients in one request.
     *
     * @param  array<int, array{number: string, message_body: string}>  $messages
     */
    public function bulk(
        array $messages,
        ?string $senderId = null,
        ?string $reference = null,
        ?string $idempotencyKey = null,
    ): BulkSmsResponse {
        return $this->sms->bulk($messages, $senderId, $reference, $idempotencyKey);
    }

    /**
     * Look up an SMS transaction by transaction ID.
     */
    public function status(string $transactionId): SmsResponse
    {
        return $this->sms->status($transactionId);
    }

    public function account(): AccountService
    {
        return $this->account;
    }

    public function payments(): PaymentService
    {
        return $this->payments;
    }

    public function sms(): SmsService
    {
        return $this->sms;
    }
}
