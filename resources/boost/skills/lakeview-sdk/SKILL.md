---
name: lakeview-sdk
description: 'ACTIVATE when working with Lakeview in a Laravel app. Use when a task says to use the Lakeview SDK, upload a video through the SDK, call the Lakeview API from PHP, ask what a call would cost, verify a Lakeview webhook, or reference `Lakeview\Sdk\`, `LakeviewConnector`, `LakeviewException` or the `lakeview-sdk` config. Covers the client and its resources, the Data classes, the multipart upload, dry runs, the one error type, retries and idempotency keys, and the lakeview.webhook middleware. Do NOT activate for raw /api/v1 HTTP work without the SDK.'
license: MIT
metadata:
  author: withlakeview
---

# Lakeview in a Laravel app

`lakeview/laravel-sdk` brings the Lakeview PHP SDK (`lakeview/php-sdk`), which has the client and one method for every operation of the API. This package adds the config, the client from the container and the webhook middleware.

**Before you write a call, read `vendor/lakeview/php-sdk/docs/methods.md`.** It lists every method and says how arguments, Data classes, uploads, dry runs, errors, retries and idempotency keys work.

## Setup

```env
LAKEVIEW_SDK_BASE_URL=https://withlakeview.com/api/v1
LAKEVIEW_SDK_TOKEN=your-api-token
LAKEVIEW_SDK_WEBHOOK_SECRET=your-webhook-signing-secret
```

`config/lakeview-sdk.php` (publish it with `php artisan vendor:publish --tag=lakeview-sdk-config`) maps those to `base_url`, `token` and `webhook.secret`; `webhook.tolerance` and `webhook.require_timestamp` are there too. The service provider binds `Lakeview\Sdk\Lakeview` as a singleton and registers the `lakeview.webhook` middleware alias.

## The client

Inject `Lakeview\Sdk\Lakeview`, or ask the container for it. There is no facade. In that file the examples call it `$lakeview`.

```php
use Lakeview\Sdk\Lakeview;

$lakeview = app(Lakeview::class);
$video = $lakeview->videos()->get($videoId, include: ['renditions', 'assets']); // VideoData
$upload = $lakeview->multipartUpload()->start(storage_path('app/intro.mp4'), 'video/mp4'); // $upload->video
```

Every failure is a `Lakeview\Sdk\LakeviewException`; tell errors apart by `$exception->kind`.

## Webhooks

Put the `lakeview.webhook` middleware on the route that receives deliveries. It answers 403 unless the delivery is signed with `webhook.secret`. A delivery with a `Lakeview-Signature` header (`t=<seconds>,v1=<hex>`, the HMAC-SHA256 of the time, a dot and the raw body) must match it and be at most `webhook.tolerance` seconds (300) from the server's clock. By default, the middleware refuses a delivery without `Lakeview-Signature`. For this release only, set `LAKEVIEW_SDK_WEBHOOK_REQUIRE_TIMESTAMP=false` to accept `Signature` alone when that header is missing. It signs only the body, so a captured delivery can pass at any time. Ignore a `meta.event_id` you have already handled. The secret may be a list `['new', 'old']` while you rotate. Match the delivery's `event` against the plain event name, such as `processing.completed`.

```php
Route::post('/webhooks/lakeview', LakeviewWebhookController::class)->middleware('lakeview.webhook');
```

Lakeview posts without a CSRF token, so leave the path out of CSRF checks in `bootstrap/app.php`, or Laravel answers 419.

## Tests

The client and its resource classes are `final`, so fake the answers and do not mock the classes. Calls to the API go through Saloon: fake them with `Saloon::fake([...])` from `saloonphp/laravel-plugin`, a dev dependency of the app, by request class (`Lakeview\Sdk\Requests\Videos\GetRequest`). The parts of a file go to storage through a client of the SDK's own: fake them with `Http::fake()`, with an `ETag` header in each answer. `Http::preventStrayRequests()` covers the parts too, and `Sleep::fake()` skips the waits between tries.

```php
Saloon::fake([GetRequest::class => MockResponse::make($body)]);
Http::fake(['*' => Http::response('', 200, ['ETag' => '"part"'])]);
```
