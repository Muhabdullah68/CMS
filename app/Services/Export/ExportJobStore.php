<?php

namespace App\Services\Export;

use Illuminate\Support\Str;

/**
 * File-backed store for asynchronous export jobs.
 *
 * Each job lives in storage/app/exports as a JSON metadata file plus the
 * generated workbook. A detached CLI worker writes the workbook so the
 * browser request never has to stay open for a long export.
 */
class ExportJobStore
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?: storage_path('app/exports');
        $this->ensureDirectory();
    }

    public function create(array $filters, int $userId, int $total = 0, string $format = 'xlsx'): string
    {
        $token = Str::random(48);
        $format = strtolower($format) === 'pdf' ? 'pdf' : 'xlsx';

        // Opportunistically clear expired jobs so the export directory does
        // not grow without bound on servers without a scheduler.
        try {
            $this->prune((int) config('exports.complaints.retention_hours', 24));
        } catch (\Throwable $e) {
            // Never let cleanup break a new export.
        }

        $this->write($token, [
            'token' => $token,
            'status' => 'queued',
            'format' => $format,
            'user_id' => $userId,
            'total' => $total,
            'filters' => $filters,
            'created_at' => now()->toIso8601String(),
        ]);

        return $token;
    }

    public function get(string $token): ?array
    {
        if (!$this->isValidToken($token)) {
            return null;
        }

        $path = $this->statusPath($token);
        if (!is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function update(string $token, array $changes): void
    {
        if (!$this->isValidToken($token)) {
            return;
        }

        $current = $this->get($token) ?: ['token' => $token];
        $this->write($token, array_merge($current, $changes, [
            'updated_at' => now()->toIso8601String(),
        ]));
    }

    public function markFailed(string $token, string $message): void
    {
        $this->update($token, [
            'status' => 'failed',
            'message' => $message,
        ]);
    }

    public function markCompleted(string $token, string $filename, int $rows): void
    {
        $this->update($token, [
            'status' => 'completed',
            'file' => $filename,
            'rows' => $rows,
            'completed_at' => now()->toIso8601String(),
        ]);
    }

    public function outputPath(string $token): string
    {
        $job = $this->get($token);
        $extension = ($job['format'] ?? 'xlsx') === 'pdf' ? 'pdf' : 'xlsx';

        return $this->directory . DIRECTORY_SEPARATOR . $token . '.' . $extension;
    }

    public function outputFilename(string $token): string
    {
        $job = $this->get($token);
        $extension = ($job['format'] ?? 'xlsx') === 'pdf' ? 'pdf' : 'xlsx';

        return 'complaints_export_' . now()->format('Y-m-d_H-i-s') . '.' . $extension;
    }

    public function workbookPath(string $token): string
    {
        return $this->outputPath($token);
    }

    public function workbookFilename(string $token): string
    {
        return $this->outputFilename($token);
    }

    public function statusPath(string $token): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $token . '.json';
    }

    public function isValidToken(string $token): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{40,64}$/', $token);
    }

    /**
     * Remove stale completed/failed jobs. Returns the number of removed jobs.
     */
    public function prune(int $hours): int
    {
        $cutoff = time() - ($hours * 3600);
        $removed = 0;

        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $statusFile) {
            if (filemtime($statusFile) >= $cutoff) {
                continue;
            }

            $token = basename($statusFile, '.json');
            @unlink($statusFile);
            @unlink($this->directory . DIRECTORY_SEPARATOR . $token . '.xlsx');
            @unlink($this->directory . DIRECTORY_SEPARATOR . $token . '.pdf');
            $removed++;
        }

        // Remove orphaned files (for example a synchronous download whose
        // response was interrupted before deleteFileAfterSend could run).
        foreach (array_merge(
            glob($this->directory . DIRECTORY_SEPARATOR . '*.xlsx') ?: [],
            glob($this->directory . DIRECTORY_SEPARATOR . '*.pdf') ?: []
        ) as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
                $removed++;
            }
        }

        return $removed;
    }

    private function write(string $token, array $data): void
    {
        file_put_contents(
            $this->statusPath($token),
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }
    }
}
