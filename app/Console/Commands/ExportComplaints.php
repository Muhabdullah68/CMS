<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Complaints\ComplaintExportService;
use App\Services\Export\ExportJobStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExportComplaints extends Command
{
    protected $signature = 'exports:complaints {token : Export job token}';

    protected $description = 'Generate a queued complaint export (XLSX or PDF)';

    public function handle(ComplaintExportService $exporter, ExportJobStore $store): int
    {
        $token = (string) $this->argument('token');
        $job = $store->get($token);

        if (!$job) {
            $this->error('Export job not found or already expired.');
            return self::FAILURE;
        }

        $user = User::find($job['user_id'] ?? null);
        if (!$user) {
            $store->markFailed($token, 'The user who requested this export no longer exists.');
            $this->error('Export user not found.');
            return self::FAILURE;
        }

        // Serialize large exports so concurrent requests never saturate both
        // vCPUs and slow down the live website. flock() blocks with no CPU use.
        $lock = fopen(storage_path('app/exports/export-worker.lock'), 'c');
        if ($lock === false) {
            $store->markFailed($token, 'Could not start the export worker. Please try again.');
            return self::FAILURE;
        }

        flock($lock, LOCK_EX);
        try {
            $store->update($token, [
                'status' => 'processing',
                'started_at' => now()->toIso8601String(),
            ]);

            $path = $store->outputPath($token);
            $onProgress = function (int $processed) use ($store, $token) {
                $store->update($token, ['processed_rows' => $processed, 'status' => 'processing']);
            };

            if (($job['format'] ?? 'xlsx') === 'pdf') {
                $rows = $exporter->writePdfToFile(
                    $job['filters'] ?? [],
                    $user,
                    $path,
                    (string) ($job['title'] ?? 'Complaints Report'),
                    null,
                    $onProgress
                );
            } else {
                $rows = $exporter->writeXlsxToFile($job['filters'] ?? [], $user, $path, $onProgress);
            }

            $store->markCompleted($token, basename($path), $rows);

            $this->info("Export {$token} completed with {$rows} rows.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Complaint export failed', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            $store->markFailed($token, 'The export could not be generated. Please try again.');
            $this->error('Export failed: ' . $e->getMessage());

            return self::FAILURE;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
