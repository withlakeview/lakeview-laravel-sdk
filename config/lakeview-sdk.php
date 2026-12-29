<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL of the Lakeview public API, version included. Every request
    | path is relative to it, so the API version is set here and nowhere else.
    |
    */

    'base_url' => env('LAKEVIEW_SDK_BASE_URL', 'https://withlakeview.com/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | API Token
    |--------------------------------------------------------------------------
    |
    | The API Token, sent as a Bearer token on every request. Left null, requests
    | go out without one and the API answers 401.
    |
    */

    'token' => env('LAKEVIEW_SDK_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Verification
    |--------------------------------------------------------------------------
    |
    | The signing secret the VerifyWebhookSignature middleware checks incoming
    | Lakeview webhooks against. To rotate, set a list ['new', 'old'] and
    | remove the old secret once deliveries signed with it have stopped.
    |
    | Lakeview-Signature signs the time and the raw body. The middleware refuses
    | a delivery if the time differs from this server's clock by more than
    | `tolerance` seconds or if the header is missing.
    |
    | Set LAKEVIEW_SDK_WEBHOOK_REQUIRE_TIMESTAMP=false to accept a delivery
    | without Lakeview-Signature on Signature alone. Signature covers only the
    | body, so a captured delivery then passes again at any time.
    |
    */

    'webhook' => [
        'secret' => env('LAKEVIEW_SDK_WEBHOOK_SECRET'),
        'tolerance' => (int) env('LAKEVIEW_SDK_WEBHOOK_TOLERANCE', 300),
        'require_timestamp' => (bool) env('LAKEVIEW_SDK_WEBHOOK_REQUIRE_TIMESTAMP', true),
    ],

];
