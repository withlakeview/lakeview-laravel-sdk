<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Lakeview\Laravel\Http\Middleware\VerifyWebhookSignature;
use Saloon\Config;

const DELIVERY = '{"event":"operation.succeeded","data":{}}';

beforeEach(function (): void {
    config()->set('lakeview-sdk.webhook.secret', 'test-secret');

    Route::post('/webhook-test', static fn (): Response => response('ok'))->middleware('lakeview.webhook');
});

function deliver(string $signature, string $header = 'HTTP_SIGNATURE'): TestResponse
{
    return test()->call('POST', '/webhook-test', server: [$header => $signature], content: DELIVERY);
}

function signedDelivery(): TestResponse
{
    return deliver(hash_hmac('sha256', DELIVERY, 'test-secret'));
}

function timestampedDelivery(?int $time = null, string $secret = 'test-secret'): TestResponse
{
    $time ??= time();

    return deliver("t={$time},v1=".hash_hmac('sha256', $time.'.'.DELIVERY, $secret), 'HTTP_LAKEVIEW_SIGNATURE');
}

it('lets a delivery signed with the configured secret through and answers 403 to any other', function (): void {
    timestampedDelivery()->assertOk();
    timestampedDelivery(secret: 'other-secret')->assertForbidden();
});

it('works as a class name too', function (): void {
    Route::post('/webhook-test', static fn (): Response => response('ok'))->middleware(VerifyWebhookSignature::class);

    timestampedDelivery()->assertOk();
    timestampedDelivery(secret: 'other-secret')->assertForbidden();
});

it('accepts both secrets of a rotation list', function (): void {
    config()->set('lakeview-sdk.webhook.secret', ['new-secret', 'test-secret']);

    timestampedDelivery(secret: 'new-secret')->assertOk();
    timestampedDelivery(secret: 'test-secret')->assertOk();
    timestampedDelivery(secret: 'retired-secret')->assertForbidden();
});

it('refuses every delivery when no usable secret is configured', function (mixed $secret): void {
    config()->set('lakeview-sdk.webhook.secret', $secret);

    timestampedDelivery(secret: '')->assertForbidden();
})->with([
    'null' => [null],
    'empty string' => [''],
    'list of empty entries' => [['', null]],
    'boolean from env' => [true],
]);

it('reads the tolerance from config', function (): void {
    config()->set('lakeview-sdk.webhook.tolerance', 60);

    timestampedDelivery(time() - 30)->assertOk();
    timestampedDelivery(time() - 90)->assertForbidden();
});

it('requires a timestamp unless config turns that off', function (array $webhookConfig): void {
    config()->set('lakeview-sdk.webhook', $webhookConfig);

    signedDelivery()->assertForbidden();
    timestampedDelivery()->assertOk();
})->with([
    'the package default' => [fn (): array => config('lakeview-sdk.webhook')],
    'a published config without the key' => [['secret' => 'test-secret']],
]);

it('accepts Signature alone when require_timestamp is false', function (): void {
    config()->set('lakeview-sdk.webhook.require_timestamp', false);

    signedDelivery()->assertOk();
});

it('follows the time that a test travels to, and leaves the clock of other Saloon clients alone', function (): void {
    $sentAt = time();
    $this->travel(10)->minutes();

    timestampedDelivery($sentAt)->assertForbidden();
    timestampedDelivery($sentAt + 600)->assertOk();
    expect(Config::getClock())->toBeNull();
});
