<?php

declare(strict_types=1);

namespace Lakeview\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Sleep;
use Lakeview\Laravel\Http\Middleware\VerifyWebhookSignature;
use Lakeview\Laravel\Http\StorageHandler;
use Lakeview\Sdk\Lakeview;
use Laravel\Telescope\Telescope;
use Saloon\Config;

final class LakeviewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/lakeview-sdk.php', 'lakeview-sdk');

        $this->app->singleton(Lakeview::class, function (Application $app): Lakeview {
            /** @var array{base_url: string, token: ?string} $config */
            $config = $app->make('config')->get('lakeview-sdk');

            return new Lakeview(
                baseUrl: $config['base_url'],
                token: $config['token'] ?? null,
                storageHandler: new StorageHandler,
            );
        });
    }

    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('lakeview.webhook', VerifyWebhookSignature::class);

        // The client waits between tries through Saloon. With this, `Sleep::fake()` in an app's test skips those waits.
        Config::sleepUsing(static fn (int $microseconds): Sleep => Sleep::usleep($microseconds));

        // With `saloonphp/laravel-plugin`, Telescope stores the API's answers. The answer that starts an
        // upload has the presigned storage addresses, and whoever holds one can overwrite the file.
        if (class_exists(Telescope::class)) {
            Telescope::hideResponseParameters(['data.attributes.presigned_urls']);
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/lakeview-sdk.php' => $this->app->configPath('lakeview-sdk.php'),
            ], 'lakeview-sdk-config');
        }
    }
}
