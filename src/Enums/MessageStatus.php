<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Enums;

/**
 * Documented SMS transaction statuses.
 *
 * UGSMS describes these as "typical" statuses, so unknown values are returned
 * as null by fromApi() instead of causing an error.
 */
enum MessageStatus: string
{
    case Accepted = 'accepted';
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    public static function fromApi(?string $status): ?self
    {
        $status = $status === null ? null : strtolower(trim($status));

        return $status === null || $status === '' ? null : self::tryFrom($status);
    }
}
