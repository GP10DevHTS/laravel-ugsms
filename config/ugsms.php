<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    |
    | Your UGSMS API key. Generate one from the UGSMS dashboard under
    | Settings -> API Settings. The same key is used for live and sandbox
    | requests; sandbox requests never send real SMS or deduct balance.
    |
    */

    'api_key' => env('UGSMS_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The live API v2 base URL. Sandbox requests automatically use the
    | documented "/sandbox" path prefix (for endpoints that support it).
    |
    */

    'base_url' => env('UGSMS_BASE_URL', 'https://www.ugsms.com/api/v2'),

    /*
    |--------------------------------------------------------------------------
    | Sender ID
    |--------------------------------------------------------------------------
    |
    | Optional default sender ID (maximum 11 characters). A per-call sender
    | ID always takes precedence over this value.
    |
    */

    'sender_id' => env('UGSMS_SENDER_ID'),

    /*
    |--------------------------------------------------------------------------
    | Sandbox Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, supported endpoints use their documented sandbox URL.
    | UGSMS documents sandbox variants for sending SMS, bulk SMS, and account
    | balance only. Calls to undocumented sandbox endpoints are rejected
    | instead of silently hitting the live API.
    |
    */

    'sandbox' => env('UGSMS_SANDBOX', false),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeouts
    |--------------------------------------------------------------------------
    |
    | Timeout values are in seconds. The connection timeout applies while
    | opening the connection; the total timeout applies to the full request.
    |
    */

    'timeout' => env('UGSMS_TIMEOUT', 30),

    'connect_timeout' => env('UGSMS_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Retries
    |--------------------------------------------------------------------------
    |
    | Retries are disabled by default. When enabled they apply only to safe
    | GET requests (balance, usage, and status). SMS and payment POST requests
    | are never retried automatically because a retry could duplicate an SMS
    | delivery or a payment request. Set UGSMS_RETRY_TIMES explicitly to opt in.
    |
    | The delay between retries is in milliseconds.
    |
    */

    'retry' => [
        'times' => env('UGSMS_RETRY_TIMES', 0),
        'delay' => env('UGSMS_RETRY_DELAY', 200),
    ],

];
