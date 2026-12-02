<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Enums;

/**
 * Documented mobile money payment statuses.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Successful = 'successful';

    public static function fromApi(?string $status): ?self
    {
        $status = $status === null ? null : strtolower(trim($status));

        return $status === null || $status === '' ? null : self::tryFrom($status);
    }
}
