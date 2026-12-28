<?php

declare(strict_types=1);

namespace Lakeview\Laravel\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Lakeview\Laravel\LakeviewServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Laravel\SaloonServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        // A storage transfer a test forgot to fake must fail, not reach the network.
        Http::preventStrayRequests();
    }

    /** @return array<int, class-string> */
    protected function getPackageProviders($app): array
    {
        return [
            TelescopeServiceProvider::class,
            SaloonServiceProvider::class,
            LakeviewServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('lakeview-sdk.base_url', 'https://api.example.test/api/v1');
        $app['config']->set('lakeview-sdk.token', 'test-token');
    }
}
