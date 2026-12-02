<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Services;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\DTOs\BulkSmsResponse;
use GP10DevHTS\UgSms\DTOs\SmsResponse;
use GP10DevHTS\UgSms\Exceptions\SandboxNotSupportedException;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Support\UgSmsConfig;

/**
 * Business operations for sending SMS and checking transaction status.
 */
final class SmsService
{
    public function __construct(
        private readonly UgSmsClientInterface $client,
        private readonly UgSmsConfig $config,
    ) {
    }

    /**
     * Send the same message to one or more recipients.
     *
     * @param  string|array<int, string|int>  $to
     * @param  string|null  $transactionId  Your idempotency key, 8-128 characters.
     *
     * @throws ValidationException
     */
    public function send(
        string|array $to,
        string $message,
        ?string $senderId = null,
        ?string $transactionId = null,
    ): SmsResponse {
        $payload = [
            'numbers' => $this->normalizeRecipients($to),
            'message_body' => $this->validatedMessage($message),
        ];

        $resolvedSenderId = $this->resolveSenderId($senderId);

        if ($resolvedSenderId !== null) {
            $payload['sender_id'] = $resolvedSenderId;
        }

        if ($transactionId !== null) {
            $payload['transaction_id'] = $this->validatedTransactionId($transactionId);
        }

        return new SmsResponse(
            $this->client->post('sms/send', $payload, sandboxable: true)
        );
    }

    /**
     * Send personalized messages to multiple recipients in one request.
     *
     * @param  array<int, array{number: string, message_body: string}>  $messages
     *
     * @throws ValidationException
     */
    public function bulk(
        array $messages,
        ?string $senderId = null,
        ?string $reference = null,
        ?string $idempotencyKey = null,
    ): BulkSmsResponse {
        $payload = [
            'messages' => $this->normalizeMessages($messages),
        ];

        $resolvedSenderId = $this->resolveSenderId($senderId);

        if ($resolvedSenderId !== null) {
            $payload['sender_id'] = $resolvedSenderId;
        }

        if ($reference !== null && trim($reference) !== '') {
            $payload['reference'] = trim($reference);
        }

        $headers = [];

        if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
            $headers['Idempotency-Key'] = trim($idempotencyKey);
        }

        return new BulkSmsResponse(
            $this->client->post('sms/send/bulk', $payload, sandboxable: true, headers: $headers)
        );
    }

    /**
     * Look up an SMS transaction by the transaction ID supplied when sending.
     *
     * @throws SandboxNotSupportedException
     * @throws ValidationException
     */
    public function status(string $transactionId): SmsResponse
    {
        if ($this->config->sandbox) {
            throw new SandboxNotSupportedException(
                'UGSMS does not document a sandbox endpoint for SMS transaction status. Disable sandbox mode to call it.'
            );
        }

        $transactionId = trim($transactionId);

        if ($transactionId === '') {
            throw new ValidationException('The transaction ID cannot be empty.');
        }

        return new SmsResponse(
            $this->client->get('sms/status/'.rawurlencode($transactionId))
        );
    }

    /**
     * @param  string|array<int, string|int>  $to
     *
     * @throws ValidationException
     */
    private function normalizeRecipients(string|array $to): string
    {
        $recipients = is_array($to) ? $to : explode(',', $to);
        $normalized = [];

        foreach ($recipients as $recipient) {
            if (! is_string($recipient) && ! is_int($recipient)) {
                throw new ValidationException('Recipient phone numbers must be strings or integers.');
            }

            $recipient = trim((string) $recipient);

            if ($recipient !== '') {
                $normalized[] = $recipient;
            }
        }

        if ($normalized === []) {
            throw new ValidationException('At least one recipient phone number is required.');
        }

        return implode(',', $normalized);
    }

    /**
     * @throws ValidationException
     */
    private function validatedMessage(string $message): string
    {
        if (trim($message) === '') {
            throw new ValidationException('The SMS message body cannot be empty.');
        }

        return $message;
    }

    /**
     * @throws ValidationException
     */
    private function resolveSenderId(?string $senderId): ?string
    {
        $senderId ??= $this->config->senderId;

        if ($senderId === null) {
            return null;
        }

        $senderId = trim($senderId);

        if ($senderId === '') {
            return null;
        }

        if (mb_strlen($senderId) > 11) {
            throw new ValidationException('The UGSMS sender ID must not exceed 11 characters.');
        }

        return $senderId;
    }

    /**
     * @throws ValidationException
     */
    private function validatedTransactionId(string $transactionId): string
    {
        $transactionId = trim($transactionId);

        if (preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $transactionId) !== 1) {
            throw new ValidationException(
                'The transaction ID must be 8-128 characters using only letters, numbers, dots, underscores, colons, or hyphens.'
            );
        }

        return $transactionId;
    }

    /**
     * @param  array<int, array{number: string, message_body: string}>  $messages
     * @return array<int, array{number: string, message_body: string}>
     *
     * @throws ValidationException
     */
    private function normalizeMessages(array $messages): array
    {
        if ($messages === []) {
            throw new ValidationException('At least one bulk message is required.');
        }

        $normalized = [];

        foreach ($messages as $index => $message) {
            if (! is_array($message)) {
                throw new ValidationException("Bulk message at index {$index} must be an array.");
            }

            $number = $message['number'] ?? null;
            $body = $message['message_body'] ?? null;

            if (! is_string($number) || trim($number) === '') {
                throw new ValidationException("Bulk message at index {$index} requires a non-empty number.");
            }

            if (! is_string($body) || trim($body) === '') {
                throw new ValidationException("Bulk message at index {$index} requires a non-empty message_body.");
            }

            $normalized[] = [
                'number' => trim($number),
                'message_body' => $body,
            ];
        }

        return $normalized;
    }
}
