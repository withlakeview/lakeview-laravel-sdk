# Lakeview for Laravel

The Laravel package for the [Lakeview](https://withlakeview.com) video API. Upload videos, manage your library, run live streams and receive webhooks, with every call and answer typed.

It brings the [Lakeview PHP SDK](https://github.com/withlakeview/lakeview-php-sdk), which has the client and every call, and adds a config file, the client from the container, a webhook middleware and a Laravel Boost skill.

## Install

```sh
composer require lakeview/laravel-sdk
```

It needs PHP 8.3 or newer and Laravel 12 or 13. Laravel finds the service provider by itself. Without Laravel, install [`lakeview/php-sdk`](https://packagist.org/packages/lakeview/php-sdk).

## Quick start

Put an API token from the Lakeview dashboard in `.env`, and a video at `storage/app/intro.mp4`:

```env
LAKEVIEW_SDK_TOKEN=<your token>
```

Add this to `routes/console.php`. Laravel hands the command the client, a `Lakeview\Sdk\Lakeview`:

```php
use Illuminate\Support\Facades\Artisan;
use Lakeview\Sdk\Lakeview;

Artisan::command('lakeview:quick-start', function (Lakeview $lakeview): void {
    // Upload the file. The SDK splits it into parts and finishes the upload.
    $upload = $lakeview->multipartUpload()->start(storage_path('app/intro.mp4'), 'video/mp4');

    // Lakeview now processes the video. Ask every two seconds until it is done.
    $video = $lakeview->videos()->get($upload->video->id);
    while (in_array($video->status, ['pending', 'processing'], true)) {
        sleep(2);
        $video = $lakeview->videos()->get($video->id);
    }

    $this->info("{$video->id} {$video->title} {$video->status}");
});
```

Run it. It prints the video's id, its title and `ready`.

```sh
php artisan lakeview:quick-start
```

## Use it in your app

Type-hint `Lakeview\Sdk\Lakeview` in a constructor, a controller method, a job or a command, and Laravel hands you the client with the address and token from config. `app(Lakeview::class)` gives the same one.

```php
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\LakeviewException;

Route::get('/videos/{videoId}', function (Lakeview $lakeview, string $videoId) {
    try {
        return view('video', ['video' => $lakeview->videos()->get($videoId)]);
    } catch (LakeviewException $exception) {
        abort_if($exception->kind === 'resource_not_found', 404);

        throw $exception;
    }
});
```

[Every method, with the rules they share](https://github.com/withlakeview/lakeview-php-sdk/blob/main/docs/methods.md), comes with the SDK, in `vendor/lakeview/php-sdk/docs/methods.md`.

## Receive a webhook

Set `LAKEVIEW_SDK_WEBHOOK_SECRET` to the endpoint's signing secret and put the `lakeview.webhook` middleware on the route. It answers 403 unless the delivery is signed with that secret.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/lakeview', function (Request $request) {
    if ($request->json('event') === 'video.updated' && $request->json('data.attributes.status') === 'ready') {
        $videoId = $request->json('data.id');
        // The video is ready. Later changes to it arrive here too, so handle repeats.
    }

    return response()->noContent();
})->middleware('lakeview.webhook');
```

Lakeview posts without a CSRF token, so leave the path out of CSRF checks in `bootstrap/app.php`, or Laravel answers 419.

Lakeview signs each delivery twice, with the same secret:

- `Lakeview-Signature` carries the time of sending and a signature over that time and the body. The middleware refuses it when the time is more than 5 minutes from your server's clock, earlier or later. So a delivery that someone captured stops passing 5 minutes after Lakeview sent it. Keep your server's clock right.
- `Signature` is a signature over the body alone. It carries no time.

When `Lakeview-Signature` is present, only that header decides whether the delivery passes. By default, a delivery without it is refused.

For this release, set `LAKEVIEW_SDK_WEBHOOK_REQUIRE_TIMESTAMP=false` to accept a delivery on `Signature` alone. Anyone who captures the delivery can then send it again at any time. If your app published `config/lakeview-sdk.php`, check the `require_timestamp` line because the app keeps the value it was published with.

Lakeview plans to stop sending the body-only `Signature` header. It will give notice first. No date is set.

Inside the 5 minutes a captured delivery still passes, and Lakeview itself can deliver an event twice. So keep the `meta.event_id` of each event you handle, and ignore one you have seen.

## Config

| Config key | Env var | Purpose |
|---|---|---|
| `base_url` | `LAKEVIEW_SDK_BASE_URL` | The API address, version included. Defaults to `https://withlakeview.com/api/v1`. |
| `token` | `LAKEVIEW_SDK_TOKEN` | Your API token. Without it the API answers 401. |
| `webhook.secret` | `LAKEVIEW_SDK_WEBHOOK_SECRET` | The signing secret the `lakeview.webhook` middleware checks. A list `['new', 'old']` accepts both while you rotate. |
| `webhook.tolerance` | `LAKEVIEW_SDK_WEBHOOK_TOLERANCE` | How many seconds the time in `Lakeview-Signature` may differ from your server's clock. Defaults to 300. |
| `webhook.require_timestamp` | `LAKEVIEW_SDK_WEBHOOK_REQUIRE_TIMESTAMP` | `true` refuses a delivery without `Lakeview-Signature`. Defaults to `true`. |

`php artisan vendor:publish --tag=lakeview-sdk-config` copies the file to `config/lakeview-sdk.php`.

## Testing your app

Fake Lakeview's answers with `Saloon::fake()` from `saloonphp/laravel-plugin`, which your app requires as a dev dependency. The parts of a file go straight to storage, not through Saloon: fake those with `Http::fake()`.

```php
use Illuminate\Support\Facades\Http;
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\Requests\Videos\DeleteRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

Saloon::fake([DeleteRequest::class => MockResponse::make('', 204)]);
Http::fake(['*' => Http::response('', 200, ['ETag' => '"part"'])]); // for a test that uploads

app(Lakeview::class)->videos()->delete('video-1');

Saloon::assertSent(DeleteRequest::class);
```

## Telescope and credentials

A file part goes to a presigned storage address, and whoever holds that address can overwrite the file. Telescope and other tools that listen to Laravel's Http client do not see these transfers.

With `saloonphp/laravel-plugin` installed, Telescope does record the API's answers. The package hides the upload addresses in them, but no other credential, such as a stream key or a signed playback address. Do not run both where people who may not see those can open Telescope.

## Upgrading from 0.17

The client, its calls and its answers keep their names under `Lakeview\Sdk`. Config keys, environment variables and the `lakeview.webhook` middleware stay too. Two classes moved, which matters only if your app names them:

| 0.17 | 0.18 |
|---|---|
| `Lakeview\Sdk\LakeviewSdkServiceProvider` | `Lakeview\Laravel\LakeviewServiceProvider` |
| `Lakeview\Sdk\Http\Middleware\VerifyWebhookSignature` | `Lakeview\Laravel\Http\Middleware\VerifyWebhookSignature` |

## Documentation

- PHP SDK guide: [withlakeview.com/docs/guides/php-sdk](https://withlakeview.com/docs/guides/php-sdk)
- API reference: [withlakeview.com/docs/api](https://withlakeview.com/docs/api)
- Every method: [docs/methods.md](https://github.com/withlakeview/lakeview-php-sdk/blob/main/docs/methods.md) in the PHP SDK
- A [Laravel Boost](https://laravel.com/docs/boost) skill ships in `resources/boost/skills/lakeview-sdk/SKILL.md`.

## Versioning and support

Releases follow [Semantic Versioning](https://semver.org) and are listed in [CHANGELOG.md](CHANGELOG.md). While the version is 0.x, a breaking change raises the minor version, so a `^` constraint takes fixes and features without breaking changes. This package and the PHP SDK have version numbers of their own: `composer update` brings a new API call without a release of this package. Report a bug in [GitHub issues](https://github.com/withlakeview/lakeview-laravel-sdk/issues); for your account, write to support@withlakeview.com.

## Development

```sh
composer install
composer q         # lint, static analysis and tests; needs ripgrep
```

`composer q` is everything a change has to pass, and it needs nothing but this repository.

## Licence

MIT. See [LICENSE](LICENSE).
