<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

use GP10DevHTS\UgSms\Enums\PaymentStatus;

/**
 * Response for a mobile money payment request.
 *
 * UGSMS returns the payment object at the top level rather than inside "data",
 * so data() is overridden to expose that object consistently.
 */
final class PaymentResponse extends Response
{
    /**
     * @return array<string, mixed>
     */
    public function payment(): array
    {
        $payment = $this->raw()['payment'] ?? null;

        return is_array($payment) ? $payment : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->payment();
    }

    /**
     * The amount in UGX, as returned by UGSMS.
     */
    public function amount(): ?float
    {
        return $this->numberValue('amount');
    }

    public function status(): ?string
    {
        return $this->stringValue('status');
    }

    public function statusEnum(): ?PaymentStatus
    {
        return PaymentStatus::fromApi($this->status());
    }

    /**
     * The UGSMS payment transaction ID.
     */
    public function transactionId(): ?string
    {
        return $this->stringValue('transaction_id');
    }

    public function phoneNumber(): ?string
    {
        return $this->stringValue('phone_number');
    }

    public function createdAt(): ?string
    {
        return $this->stringValue('created_at');
    }

    public function paidAt(): ?string
    {
        return $this->stringValue('paid_at');
    }

    public function paymentMessage(): ?string
    {
        return $this->stringValue('message');
    }
}
