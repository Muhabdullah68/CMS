<?php

namespace App\Console\Commands;

use App\Models\Complaint;
use App\Notifications\ComplaintStatusUpdated;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillNotifications extends Command
{
    protected $signature = 'notifications:backfill
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Rewrite old vague complaint notifications with ticket number, status, technician and remarks';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $rows = DB::table('notifications')
            ->orderBy('created_at')
            ->get();

        $updated = 0;
        $skipped = 0;
        $missing = 0;

        foreach ($rows as $row) {
            $data = json_decode((string) $row->data, true);
            if (! is_array($data)) {
                $skipped++;
                continue;
            }

            $complaintId = $data['complaint_id'] ?? null;
            if (! $complaintId) {
                $skipped++;
                continue;
            }

            $complaint = Complaint::withTrashed()
                ->with(['category', 'assignedEmployee.designation'])
                ->find((int) $complaintId);

            if (! $complaint) {
                $missing++;
                $payload = $this->fallbackPayload((int) $complaintId, $data);
            } else {
                $status = $data['status'] ?? null;
                if ($status === null || $status === '') {
                    $status = $complaint->status;
                }

                $event = 'status';
                if (($data['status'] ?? '') === 'assigned') {
                    $event = 'assigned';
                }

                $notification = new ComplaintStatusUpdated($complaint, $status, null, $event);
                $payload = $notification->toArray(new \stdClass());
            }

            if ($dryRun) {
                $this->line("#{$row->id} => {$payload['title']} | {$payload['message']}");
            } else {
                DB::table('notifications')->where('id', $row->id)->update([
                    'data' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                ]);
            }

            $updated++;
        }

        $this->info(($dryRun ? 'Would update' : 'Updated') . " {$updated} notification(s); skipped {$skipped}; missing complaint {$missing}.");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $old
     * @return array<string, mixed>
     */
    protected function fallbackPayload(int $complaintId, array $old): array
    {
        $status = strtolower(trim((string) ($old['status'] ?? '')));
        $label = $status === '' ? 'Status Updated' : ucwords(str_replace('_', ' ', $status));

        return [
            'complaint_id' => $complaintId,
            'ticket_number' => (string) ($old['ticket_number'] ?? ''),
            'status' => $status,
            'status_label' => $label,
            'message' => 'Your complaint was updated. Open the app for the latest details.',
            'title' => 'Complaint #' . $complaintId . ' • ' . $label,
            'type' => 'status_update',
            'route' => '/complaint-tracking',
        ];
    }
}
