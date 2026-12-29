<?php

declare(strict_types=1);

namespace Lakeview\Laravel\Http\Middleware;

use Carbon\FactoryImmutable;
use Closure;
use Illuminate\Http\Request;
use Lakeview\Sdk\Webhook;
use Saloon\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a webhook delivery with 403 unless it is signed with one of the configured secrets.
 * The secret comes from config, so a rotated secret takes effect when the app next boots. With
 * cached config, the old secret stays in use until `config:cache` is run again.
 *
 * {@see Webhook::verify()} says what a good signature is, and why a handler should also ignore
 * an event id it has already handled.
 */
final class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->isFromLakeview($request), 403);

        return $next($request);
    }

    private function isFromLakeview(Request $request): bool
    {
        // Laravel's clock, so that `travelTo()` in an app's test moves the time of the check. It is
        // put back at once, because Saloon's clock belongs to every Saloon client of the app.
        $clock = Config::getClock();
        Config::setClock(FactoryImmutable::getDefaultInstance());

        try {
            return Webhook::verify(
                secrets: (array) config('lakeview-sdk.webhook.secret'),
                body: $request->getContent(),
                headers: $request->headers->all(),
                tolerance: (int) (config('lakeview-sdk.webhook.tolerance') ?? 300),
                requireTimestamp: (bool) (config('lakeview-sdk.webhook.require_timestamp') ?? true),
            );
        } finally {
            Config::setClock($clock);
        }
    }
}
