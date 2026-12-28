<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Lakeview\Sdk\Requests\Videos\GetRequest;
use PhpParser\Error;
use PhpParser\ParserFactory;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * A reader pastes these snippets. One that does not work fails them on their first try.
 *
 * @return list<string>
 */
function readmePhpSnippets(): array
{
    preg_match_all('/```php\n(.*?)```/s', (string) file_get_contents(dirname(__DIR__, 2).'/README.md'), $matches);

    return $matches[1];
}

/** Runs the one snippet that contains the text, as an app that has it in a routes file would. */
function runReadmeSnippet(string $text): void
{
    $snippets = array_values(array_filter(readmePhpSnippets(), static fn (string $snippet): bool => str_contains($snippet, $text)));

    expect($snippets)->toHaveCount(1);
    eval($snippets[0]);
}

it('has only PHP snippets that parse in the README', function (): void {
    $parser = (new ParserFactory())->createForHostVersion();
    $broken = [];

    foreach (readmePhpSnippets() as $snippet) {
        try {
            $parser->parse("<?php\n".$snippet);
        } catch (Error $error) {
            $broken[] = $error->getMessage()."\n".$snippet;
        }
    }

    expect(readmePhpSnippets())->not->toBeEmpty()
        ->and($broken)->toBe([]);
});

it('uploads a video with the quick start command', function (): void {
    $answers = fakeUploadCalls();
    $video = $answers['video'];
    $video['data']['attributes']['status'] = 'ready';
    Saloon::mockClient()->addResponse(MockResponse::make($video), GetRequest::class);
    Http::fake(['storage.example.test/*' => Http::response('', 200, ['ETag' => '"etag"'])]);

    app()->useStoragePath(dirname(tempUploadFile('app/intro.mp4'), 2));
    runReadmeSnippet('lakeview:quick-start');

    $this->artisan('lakeview:quick-start')->expectsOutput('vid-1 clip.mp4 ready')->assertSuccessful();
});

it('receives a delivery on the webhook route', function (): void {
    config()->set('lakeview-sdk.webhook.secret', 'test-secret');
    runReadmeSnippet("Route::post('/webhooks/lakeview'");

    $body = '{"event":"video.updated","data":{"id":"vid-1","attributes":{"status":"ready"}}}';
    $time = time();
    $signature = "t={$time},v1=".hash_hmac('sha256', $time.'.'.$body, 'test-secret');

    $this->call('POST', '/webhooks/lakeview', server: ['HTTP_LAKEVIEW_SIGNATURE' => $signature], content: $body)->assertNoContent();
    $this->call('POST', '/webhooks/lakeview', content: $body)->assertForbidden();
});
