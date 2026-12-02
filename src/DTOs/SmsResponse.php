<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

use GP10DevHTS\UgSms\Enums\MessageStatus;

/**
 * Response for a single SMS send or transaction status lookup.
 */
final class SmsResponse extends Response
{
    public function transactionId(): ?string
    {
        return $this->stringValue('transaction_id');
    }

    /**
     * Present on duplicate-protected responses that return an existing message.
     */
    public function messageId(): ?string
    {
        return $this->stringValue('message_id');
    }

    /**
     * The raw status string reported by UGSMS.
     */
    public function status(): ?string
    {
        return $this->stringValue('status');
    }

    public function statusEnum(): ?MessageStatus
    {
        return MessageStatus::fromApi($this->status());
    }

    public function responseMessage(): ?string
    {
        return $this->stringValue('response_message');
    }

    public function recipients(): ?int
    {
        return $this->integerValue('recipients');
    }

    public function numberOfMessages(): ?int
    {
        return $this->integerValue('number_of_messages');
    }

    public function estimatedCost(): ?float
    {
        return $this->numberValue('estimated_cost');
    }

    public function remainingBalance(): ?float
    {
        return $this->numberValue('remaining_balance');
    }

    public function apiVersion(): ?string
    {
        return $this->stringValue('api_version');
    }

    public function timestamp(): ?string
    {
        return $this->stringValue('timestamp');
    }

    /**
     * True when UGSMS recognised a repeated transaction ID and did not resend.
     */
    public function isDuplicate(): bool
    {
        return ($this->raw()['duplicate'] ?? false) === true;
    }
}
