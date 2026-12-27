<?php

declare(strict_types=1);

use Illuminate\Support\Sleep;
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\Requests\Videos\DeleteRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('gives the client the address and the token from config', function (): void {
    Saloon::fake([DeleteRequest::class => MockResponse::make('', 204)]);

    app(Lakeview::class)->videos()->delete('vid-1');

    Saloon::assertSent(static fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUrl() === 'https://api.example.test/api/v1/videos/vid-1'
        && $response->getPsrRequest()->getHeaderLine('Authorization') === 'Bearer test-token');
});

it('lets Sleep::fake() skip the wait before a call is tried again', function (): void {
    Saloon::fake([MockResponse::make([], 503), MockResponse::make('', 204)]);

    app(Lakeview::class)->videos()->delete('vid-1');

    Sleep::assertSleptTimes(1);
});
