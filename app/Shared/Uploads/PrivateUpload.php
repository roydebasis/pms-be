<?php

namespace App\Shared\Uploads;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Single primitive for every user-supplied file handled by the API (AD-18).
 * All operations use the private `local` disk; controllers keep ownership of
 * authorization, database state, audit events and signed URL issuance.
 */
final class PrivateUpload
{
    private const DISK = 'local';

    /**
     * @return array<int, string>
     */
    public function rules(string $mimes, int $maxKilobytes, bool $imageOnly = false): array
    {
        return [
            'required',
            $imageOnly ? 'image' : 'file',
            'mimes:'.$mimes,
            'max:'.$maxKilobytes,
        ];
    }

    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public function exists(?string $path): bool
    {
        return $path !== null && Storage::disk(self::DISK)->exists($path);
    }

    public function delete(?string $path): void
    {
        if ($this->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function deletePrevious(?string $previous, string $current): void
    {
        if ($previous !== null && $previous !== $current) {
            $this->delete($previous);
        }
    }

    public function download(string $path, string $name): StreamedResponse
    {
        return Storage::disk(self::DISK)->download($path, $name);
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(?string $path): array
    {
        if (! $this->exists($path)) {
            return ['path_set' => false, 'mime' => null, 'size' => null, 'uploaded_at' => null];
        }

        return [
            'path_set' => true,
            'mime' => Storage::disk(self::DISK)->mimeType($path),
            'size' => Storage::disk(self::DISK)->size($path),
            'uploaded_at' => Carbon::createFromTimestamp(
                Storage::disk(self::DISK)->lastModified($path),
            )->toISOString(),
        ];
    }
}
