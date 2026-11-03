<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageStorageService
{
    public const DISK_PRIMARY = 's3';

    public const DISK_FALLBACK = 'public';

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
     * Never throws: on any failure it falls back to local disk, and if even
     * that fails it returns a null path so the caller can continue.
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

        // Try the primary (self-hosted S3) disk first.
        try {
            $stream = fopen($file->getRealPath(), 'r');
            $ok = Storage::disk(self::DISK_PRIMARY)->writeStream($path, $stream, [
                'ContentType' => $mime,
                'ACL' => 'public-read',
            ]);
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($ok === false) {
                throw new \RuntimeException('Primary disk writeStream() returned false');
            }

            return [
                'url' => Storage::disk(self::DISK_PRIMARY)->url($path),
                'path' => $path,
                'provider' => self::DISK_PRIMARY,
                'original_name' => $originalName,
                'mime' => $mime,
                'size' => $size,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Primary storage failed, using fallback disk', [
                'disk' => self::DISK_PRIMARY,
                'error' => $e->getMessage(),
            ]);
        }

        // Fallback to local public disk.
        try {
            Storage::disk(self::DISK_FALLBACK)->put($path, file_get_contents($file->getRealPath()));

            return [
                'url' => Storage::disk(self::DISK_FALLBACK)->url($path),
                'path' => $path,
                'provider' => self::DISK_FALLBACK,
                'original_name' => $originalName,
                'mime' => $mime,
                'size' => $size,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Fallback storage also failed; attachment dropped', [
                'error' => $e->getMessage(),
            ]);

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
    }

    /**
     * Delete a stored file from whichever disk holds it.
     */
    public function delete(?string $path, ?string $provider = null): bool
    {
        if (empty($path)) {
            return false;
        }

        $providers = $provider ? [$provider] : [self::DISK_PRIMARY, self::DISK_FALLBACK];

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

    /**
     * Resolve a URL for a stored path.
     *
     * When a provider is supplied (the value persisted with the attachment) we
     * trust it and build the URL directly, because some S3-compatible backends
     * (e.g. RustFS) do not reliably answer HeadObject/exists().
     */
    public function url(?string $path, ?string $provider = null): ?string
    {
        if (empty($path)) {
            return null;
        }

        if ($provider) {
            try {
                return Storage::disk($provider)->url($path);
            } catch (\Throwable $e) {
                // fall through to probing both disks
            }
        }

        $providers = [self::DISK_PRIMARY, self::DISK_FALLBACK];

        foreach ($providers as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    return Storage::disk($disk)->url($path);
                }
            } catch (\Throwable $e) {
                // ignore and try next
            }
        }

        return null;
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
