<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ImageStorageService
{
    public const DISK_PRIMARY = 'local';

    public const DISK_LEGACY_PUBLIC = 'public';

    public const TEMPORARY_URL_MINUTES = 10;

    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/bmp',
        'application/pdf',
    ];

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'pdf'];

    /**
     * Store an uploaded file and return its metadata.
     *
     * Never throws. Failed writes return a null path so the caller can report
     * that the attachment was not stored.
     *
     * @return array{url: ?string, path: ?string, provider: string, original_name: string, mime: ?string, size: int, error: ?string}
     */
    public function store(UploadedFile $file, string $directory = 'complaints'): array
    {
        $originalName = $file->getClientOriginalName() ?: 'upload';
        $mime = $file->getMimeType();
        $size = (int) $file->getSize();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        $validationError = $this->validate($mime, $extension, $size);

        if ($validationError !== null) {
            return [
                'url' => null,
                'path' => null,
                'provider' => 'none',
                'original_name' => $originalName,
                'mime' => $mime,
                'size' => $size,
                'error' => $validationError,
            ];
        }

        $path = $this->buildPath($directory, $extension);

        // The local disk is rooted at storage/app/private and is not web-served.
        try {
            $stream = fopen($file->getRealPath(), 'r');
            $ok = Storage::disk(self::DISK_PRIMARY)->writeStream($path, $stream, [
                'visibility' => 'private',
            ]);

            if ($ok === false) {
                throw new \RuntimeException('Private disk writeStream() returned false');
            }

            return [
                'url' => null,
                'path' => $path,
                'provider' => self::DISK_PRIMARY,
                'original_name' => $originalName,
                'mime' => $mime,
                'size' => $size,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Private attachment storage failed', [
                'disk' => self::DISK_PRIMARY,
                'error' => $e->getMessage(),
            ]);
        } finally {
            if (isset($stream) && is_resource($stream)) {
                fclose($stream);
            }
        }

        return [
            'url' => null,
            'path' => null,
            'provider' => 'none',
            'original_name' => $originalName,
            'mime' => $mime,
            'size' => $size,
            'error' => 'storage_failed',
        ];
    }

    /**
     * Create a short-lived bearer URL after the caller has authorized access.
     */
    public function temporaryUrl(int $attachmentId): string
    {
        return URL::temporarySignedRoute(
            'attachments.download',
            now()->addMinutes(self::TEMPORARY_URL_MINUTES),
            ['attachment' => $attachmentId],
        );
    }

    /**
     * Check for a stored file without creating a public storage URL.
     */
    public function exists(?string $path, ?string $provider = null): bool
    {
        if (empty($path)) {
            return false;
        }

        $disks = $provider ? [$provider] : [self::DISK_PRIMARY, self::DISK_LEGACY_PUBLIC, 's3'];

        foreach ($disks as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Continue probing legacy disks when no provider was recorded.
            }
        }

        return false;
    }

    /**
     * Delete a stored file from whichever disk holds it.
     */
    public function delete(?string $path, ?string $provider = null): bool
    {
        if (empty($path)) {
            return false;
        }

        $providers = $provider ? [$provider] : [self::DISK_PRIMARY, self::DISK_LEGACY_PUBLIC, 's3'];

        foreach ($providers as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);

                    return true;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to delete attachment', ['disk' => $disk, 'path' => $path, 'error' => $e->getMessage()]);
            }
        }

        return false;
    }

    protected function validate(?string $mime, string $extension, int $size): ?string
    {
        if ($size <= 0) {
            return 'empty_file';
        }

        if ($size > self::MAX_BYTES) {
            return 'file_too_large';
        }

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return 'invalid_extension';
        }

        if ($mime !== null && ! in_array($mime, self::ALLOWED_MIMES, true)) {
            return 'invalid_mime';
        }

        return null;
    }

    protected function buildPath(string $directory, string $extension): string
    {
        $extension = $extension !== '' ? $extension : 'bin';

        return trim($directory, '/').'/'.now()->format('Y/m').'/'.Str::uuid()->toString().'.'.$extension;
    }
}
