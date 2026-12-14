<?php

namespace App\Console\Commands;

use App\Services\Export\ExportJobStore;
use Illuminate\Console\Command;

class PruneComplaintExports extends Command
{
    protected $signature = 'exports:prune {--hours= : Override the configured retention window}';

    protected $description = 'Delete expired complaint export jobs and workbooks';

    public function handle(ExportJobStore $store): int
    {
        $hours = (int) ($this->option('hours') ?: config('exports.complaints.retention_hours', 24));
        $removed = $store->prune($hours);

        $this->info("Removed {$removed} expired export job(s).");

        return self::SUCCESS;
    }
}
