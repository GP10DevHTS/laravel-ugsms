<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Services;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\DTOs\BalanceResponse;
use GP10DevHTS\UgSms\DTOs\UsageResponse;
use GP10DevHTS\UgSms\Exceptions\SandboxNotSupportedException;
use GP10DevHTS\UgSms\Support\UgSmsConfig;

/**
 * Account balance and usage operations.
 */
final class AccountService
{
    public function __construct(
        private readonly UgSmsClientInterface $client,
        private readonly UgSmsConfig $config,
    ) {
    }

    /**
     * Get the current account balance.
     */
    public function balance(): BalanceResponse
    {
        return new BalanceResponse(
            $this->client->get('account/balance', sandboxable: true)
        );
    }

    /**
     * Get account usage and per-segment pricing information.
     *
     * @throws SandboxNotSupportedException
     */
    public function usage(): UsageResponse
    {
        if ($this->config->sandbox) {
            throw new SandboxNotSupportedException(
                'UGSMS does not document a sandbox endpoint for account usage. Disable sandbox mode to call it.'
            );
        }

        return new UsageResponse(
            $this->client->get('account/usage')
        );
    }
}
