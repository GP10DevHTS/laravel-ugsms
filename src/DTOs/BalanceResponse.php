<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

/**
 * Response for the account balance endpoint.
 */
final class BalanceResponse extends Response
{
    public function balance(): ?float
    {
        return $this->numberValue('balance');
    }

    public function currency(): ?string
    {
        return $this->stringValue('currency');
    }

    /**
     * The masked API key returned by UGSMS, not the key stored locally.
     */
    public function apiKey(): ?string
    {
        return $this->stringValue('api_key');
    }

    public function apiKeyExpires(): ?string
    {
        return $this->stringValue('api_key_expires');
    }

    public function lastApiUsed(): ?string
    {
        return $this->stringValue('last_api_used');
    }

    /**
     * Present on the documented sandbox balance response.
     */
    public function pricePerSms(): ?float
    {
        return $this->numberValue('price_per_sms');
    }

    public function apiVersion(): ?string
    {
        return $this->stringValue('api_version');
    }
}
