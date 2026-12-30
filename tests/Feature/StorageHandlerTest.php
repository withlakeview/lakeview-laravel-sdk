<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\LakeviewException;
use Laravel\Telescope\Telescope;
use Psr\Http\Message\RequestInterface;

const PART_ADDRESS = 'https://storage.example.test/uploads/u-1/parts/1?X-Amz-Signature=sig-1';

beforeEach(function (): void {
    fakeUploadCalls();
});

afterEach(function (): void {
    Telescope::stopRecording();
    Telescope::flushEntries();
});

/** What Telescope recorded, as one text to look for an address in. */
function telescopeEntries(): string
{
    return json_encode(array_map(static fn ($entry): array => $entry->content, Telescope::$entriesQueue), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
}

it('sends file parts through Http::fake(), which records them', function (): void {
    Http::fake(['storage.example.test/*' => Http::response('', 200, ['ETag' => '"etag"'])]);

    $upload = app(Lakeview::class)->multipartUpload()->start(tempUploadFile(), 'video/mp4');

    expect($upload->video->id)->toBe('vid-1');
    Http::assertSentInOrder([
        static fn (Request $request): bool => $request->method() === 'PUT' && $request->url() === PART_ADDRESS && $request->body() === '0123',
        static fn (Request $request): bool => $request->method() === 'PUT' && str_contains($request->url(), 'parts/2') && $request->body() === '4567',
    ]);
});

it('refuses a file part that a test did not fake', function (): void {
    Http::fake(['other.example.test/*' => Http::response()]);

    expect(static fn () => app(Lakeview::class)->multipartUpload()->start(tempUploadFile(), 'video/mp4'))
        ->toThrow(static function (LakeviewException $exception): void {
            expect($exception->kind)->toBe('storage')
                ->and($exception->getMessage())->toContain('StrayRequestException');
        });
});

it('sends a file part over the network when nothing is faked', function (): void {
    fakeUploadCalls('http://127.0.0.1:1');
    Http::allowStrayRequests();

    // Nothing listens on port 1, so only a part that went out can fail this way.
    expect(static fn () => app(Lakeview::class)->multipartUpload()->start(tempUploadFile(), 'video/mp4'))
        ->toThrow(LakeviewException::class, 'ConnectException');
});

it('keeps presigned addresses from Telescope and from global Http middleware', function (Closure $answer): void {
    $seen = [];
    Http::globalRequestMiddleware(static function (RequestInterface $request) use (&$seen): RequestInterface {
        $seen[] = (string) $request->getUri();

        return $request;
    });
    Http::fake(['storage.example.test/*' => $answer]);
    Telescope::startRecording(false);

    // Shows that both would see an ordinary transfer to the same address.
    rescue(static fn () => Http::put(PART_ADDRESS), report: false);
    expect($seen)->toBe([PART_ADDRESS])
        ->and(telescopeEntries())->toContain(PART_ADDRESS);

    $seen = [];
    Telescope::flushEntries();
    rescue(static fn () => app(Lakeview::class)->multipartUpload()->start(tempUploadFile(), 'video/mp4'), report: false);

    expect($seen)->toBe([])
        ->and(telescopeEntries())->toContain('https://api.example.test/api/v1/uploads')->not->toContain('X-Amz-Signature=sig-');
})->with([
    'stored' => [static fn () => Http::response('', 200, ['ETag' => '"etag"'])],
    'refused connection' => [static fn () => Http::failedConnection()],
]);
