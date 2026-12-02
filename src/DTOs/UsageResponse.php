<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

/**
 * Response for the account usage endpoint.
 */
final class UsageResponse extends Response
{
    public function userId(): ?int
    {
        return $this->integerValue('user_id');
    }

    public function accountBalance(): ?float
    {
        return $this->numberValue('account_balance');
    }

    public function messagePricePerSegment(): ?float
    {
        return $this->numberValue('message_price_per_segment');
    }

    public function apiVersion(): ?string
    {
        return $this->stringValue('api_version');
    }

    public function timestamp(): ?string
    {
        return $this->stringValue('timestamp');
    }
}
