<?php

declare(strict_types=1);

use Lakeview\Sdk\Requests\Uploads\CreateSessionRequest;
use Lakeview\Sdk\Requests\Uploads\FinalizeRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

/**
 * Fakes Lakeview's answers to the upload of a file that has two parts of 4 bytes.
 *
 * @return array{session: array<string, mixed>, video: array<string, mixed>}
 */
function fakeUploadCalls(string $storage = 'https://storage.example.test'): array
{
    $json = str_replace('https://storage.example.test', $storage, (string) file_get_contents(__DIR__.'/upload.json'));
    $answers = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

    Saloon::fake([
        CreateSessionRequest::class => MockResponse::make($answers['session'], 201),
        FinalizeRequest::class => MockResponse::make($answers['video'], 201),
    ]);

    return $answers;
}

/** An 8-byte file in a temporary folder of its own. */
function tempUploadFile(string $name = 'clip.mp4'): string
{
    $folder = sys_get_temp_dir().'/lkv-upload-'.bin2hex(random_bytes(6));
    $path = "{$folder}/{$name}";
    mkdir(dirname($path), recursive: true);
    file_put_contents($path, '01234567');
    register_shutdown_function(static fn (): bool => (new Illuminate\Filesystem\Filesystem)->deleteDirectory($folder));

    return $path;
}
