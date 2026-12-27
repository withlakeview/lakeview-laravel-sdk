<?php

declare(strict_types=1);

namespace Lakeview\Laravel\Http;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Utils;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;
use SensitiveParameter;

/**
 * Sends the file parts of an upload, and lets `Http::fake()`, `Http::preventStrayRequests()` and
 * `Http::assertSent()` work on them in an app's tests.
 *
 * A part goes to a presigned storage address, and whoever holds that address can overwrite the
 * file. An ordinary `Http::put()` would show the address to Telescope, Nightwatch and Pulse, which
 * store it. So this uses only the fake and the recorder of Laravel's Http client, and leaves out
 * its events and its global middleware, where those tools listen.
 *
 * @internal
 */
final readonly class StorageHandler
{
    /** Kept between parts, so that they share one connection to storage. */
    private Closure $transfer;

    public function __construct()
    {
        $this->transfer = Utils::chooseHandler()(...);
    }

    /** @param  array<string, mixed>  $options */
    public function __invoke(#[SensitiveParameter] RequestInterface $request, #[SensitiveParameter] array $options): PromiseInterface
    {
        // Made for each part, because it copies the fakes that are set at that moment.
        $http = Http::createPendingRequest();
        $send = $http->buildRecorderHandler()($http->buildStubHandler()($this->transfer));

        // Laravel 12 uses both options without checking that they are there, so an upload fails without them.
        return $send($request, [...$options, 'laravel_data' => [], 'on_stats' => static function (): void {}]);
    }
}
