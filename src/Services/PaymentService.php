<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Services;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\DTOs\PaymentResponse;
use GP10DevHTS\UgSms\Exceptions\SandboxNotSupportedException;
use GP10DevHTS\UgSms\Exceptions\ValidationException;
use GP10DevHTS\UgSms\Support\UgSmsConfig;

/**
 * Mobile money top-up operations.
 */
final class PaymentService
{
    /**
     * The documented minimum payment amount in UGX.
     */
    public const MINIMUM_AMOUNT = 5000;

    public function __construct(
        private readonly UgSmsClientInterface $client,
        private readonly UgSmsConfig $config,
    ) {
    }

    /**
     * Initiate a mobile money payment request.
     *
     * A successful response means the payment was created and the approval
     * prompt was sent; it does not mean the customer has completed payment.
     *
     * @throws SandboxNotSupportedException
     * @throws ValidationException
     */
    public function create(
        int|float $amount,
        string $phoneNumber,
        ?string $callbackUrl = null,
    ): PaymentResponse {
        if ($this->config->sandbox) {
            throw new SandboxNotSupportedException(
                'UGSMS does not document a sandbox endpoint for payments. Disable sandbox mode to call it.'
            );
        }

        if (! is_finite((float) $amount) || $amount < self::MINIMUM_AMOUNT) {
            throw new ValidationException(
                'The payment amount must be at least 5,000 UGX.'
            );
        }

        $phoneNumber = trim($phoneNumber);

        if ($phoneNumber === '') {
            throw new ValidationException('The mobile money phone number cannot be empty.');
        }

        $payload = [
            'amount' => $amount,
            'phone_number' => $phoneNumber,
        ];

        if ($callbackUrl !== null) {
            $payload['callback_url'] = $this->validatedCallbackUrl($callbackUrl);
        }

        return new PaymentResponse(
            $this->client->post('payments', $payload)
        );
    }

    /**
     * @throws ValidationException
     */
    private function validatedCallbackUrl(string $callbackUrl): string
    {
        $callbackUrl = trim($callbackUrl);
        $scheme = strtolower((string) parse_url($callbackUrl, PHP_URL_SCHEME));

        if (
            $callbackUrl === ''
            || filter_var($callbackUrl, FILTER_VALIDATE_URL) === false
            || ! in_array($scheme, ['http', 'https'], true)
        ) {
            throw new ValidationException('The callback URL must be a valid HTTP or HTTPS URL.');
        }

        return $callbackUrl;
    }
}
