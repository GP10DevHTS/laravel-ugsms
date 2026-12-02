<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Facades;

use GP10DevHTS\UgSms\DTOs\BulkSmsResponse;
use GP10DevHTS\UgSms\DTOs\SmsResponse;
use GP10DevHTS\UgSms\Services\AccountService;
use GP10DevHTS\UgSms\Services\PaymentService;
use GP10DevHTS\UgSms\Services\SmsService;
use GP10DevHTS\UgSms\UgSms as UgSmsManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static SmsResponse send(string|array $to, string $message, ?string $senderId = null, ?string $transactionId = null)
 * @method static BulkSmsResponse bulk(array $messages, ?string $senderId = null, ?string $reference = null, ?string $idempotencyKey = null)
 * @method static SmsResponse status(string $transactionId)
 * @method static AccountService account()
 * @method static PaymentService payments()
 * @method static SmsService sms()
 *
 * @see \GP10DevHTS\UgSms\UgSms
 */
final class UgSms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return UgSmsManager::class;
    }
}
