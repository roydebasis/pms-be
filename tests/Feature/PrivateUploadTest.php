<?php

use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function privateUpload(): PrivateUpload
{
    return new PrivateUpload;
}

beforeEach(function () {
    Storage::fake('local');
});

it('stores files on the private disk and reports derived metadata', function () {
    $path = privateUpload()->store(UploadedFile::fake()->image('me.png'), 'avatars/users/1');

    expect($path)->toStartWith('avatars/users/1/')
        ->and(privateUpload()->exists($path))->toBeTrue();
    Storage::disk('local')->assertExists($path);

    $metadata = privateUpload()->metadata($path);
    expect($metadata['path_set'])->toBeTrue()
        ->and($metadata['mime'])->toContain('image/')
        ->and($metadata['size'])->toBeGreaterThan(0)
        ->and($metadata['uploaded_at'])->toBeString()
        ->and($metadata)->not->toHaveKey('path');

    expect(privateUpload()->metadata(null))->toBe([
        'path_set' => false,
        'mime' => null,
        'size' => null,
        'uploaded_at' => null,
    ]);
});

it('deletes only a different previous file', function () {
    $first = privateUpload()->store(UploadedFile::fake()->image('first.png'), 'avatars/users/1');
    $second = privateUpload()->store(UploadedFile::fake()->image('second.png'), 'avatars/users/1');

    privateUpload()->deletePrevious($first, $first);
    Storage::disk('local')->assertExists($first);

    privateUpload()->deletePrevious($first, $second);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);
});

it('composes validation rules from caller-supplied config values', function () {
    expect(privateUpload()->rules('pdf,jpg', 10240))->toBe([
        'required', 'file', 'mimes:pdf,jpg', 'max:10240',
    ])->and(privateUpload()->rules('jpg,png', 2048, true))->toBe([
        'required', 'image', 'mimes:jpg,png', 'max:2048',
    ]);
});

it('streams a stored file from the private disk', function () {
    $path = privateUpload()->store(UploadedFile::fake()->image('me.png'), 'avatars/tenants/1');

    $response = privateUpload()->download($path, 'me.png');

    expect($response->getStatusCode())->toBe(200);
});
