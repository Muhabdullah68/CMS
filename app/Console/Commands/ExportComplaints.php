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

    protected $description = 'Generate a queued complaint export workbook';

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

        $store->update($token, [
            'status' => 'processing',
            'started_at' => now()->toIso8601String(),
        ]);

        try {
            $path = $store->workbookPath($token);
            $rows = $exporter->writeXlsxToFile($job['filters'] ?? [], $user, $path);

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
        }
    }
}
