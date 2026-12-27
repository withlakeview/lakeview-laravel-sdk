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

function signedDelivery(string $secret = 'test-secret'): TestResponse
{
    return deliver(hash_hmac('sha256', DELIVERY, $secret));
}

function timestampedDelivery(int $time): TestResponse
{
    return deliver("t={$time},v1=".hash_hmac('sha256', $time.'.'.DELIVERY, 'test-secret'), 'HTTP_LAKEVIEW_SIGNATURE');
}

it('lets a delivery signed with the configured secret through and answers 403 to any other', function (): void {
    signedDelivery()->assertOk();
    signedDelivery('other-secret')->assertForbidden();
});

it('works as a class name too', function (): void {
    Route::post('/webhook-test', static fn (): Response => response('ok'))->middleware(VerifyWebhookSignature::class);

    signedDelivery()->assertOk();
    signedDelivery('other-secret')->assertForbidden();
});

it('accepts both secrets of a rotation list', function (): void {
    config()->set('lakeview-sdk.webhook.secret', ['new-secret', 'test-secret']);

    signedDelivery('new-secret')->assertOk();
    signedDelivery('test-secret')->assertOk();
    signedDelivery('retired-secret')->assertForbidden();
});

it('refuses every delivery when no usable secret is configured', function (mixed $secret): void {
    config()->set('lakeview-sdk.webhook.secret', $secret);

    signedDelivery('')->assertForbidden();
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

it('refuses a delivery without a time when config asks for one', function (): void {
    config()->set('lakeview-sdk.webhook.require_timestamp', true);

    signedDelivery()->assertForbidden();
    timestampedDelivery(time())->assertOk();
});

it('follows the time that a test travels to, and leaves the clock of other Saloon clients alone', function (): void {
    $sentAt = time();
    $this->travel(10)->minutes();

    timestampedDelivery($sentAt)->assertForbidden();
    timestampedDelivery($sentAt + 600)->assertOk();
    expect(Config::getClock())->toBeNull();
});
