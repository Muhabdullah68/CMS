<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ComplaintStatusUpdated extends Notification
{
    use Queueable;

    protected $complaint;
    protected $status;
    protected $remarks;
    protected $event;

    /**
     * @param  mixed       $complaint  Complaint model
     * @param  mixed       $status     Status key (or numeric id) that changed
     * @param  string|null $remarks    Office remarks / assignment notes
     * @param  string      $event      "status" or "assigned"
     */
    public function __construct($complaint, $status = null, $remarks = null, string $event = 'status')
    {
        $this->complaint = $complaint;
        $this->status = $status;
        $this->remarks = is_string($remarks) ? trim($remarks) : null;
        $this->event = $event === 'assigned' ? 'assigned' : 'status';
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * In-app representation. The same fields are used for push so the two
     * surfaces always agree.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusKey = $this->statusKey();
        $statusLabel = $this->statusLabel($statusKey);
        $ticket = $this->ticketNumber();

        $title = $ticket !== ''
            ? $ticket . ' • ' . $statusLabel
            : $statusLabel;

        return [
            'complaint_id' => $this->complaint->id,
            'ticket_number' => $ticket,
            'status' => $statusKey,
            'status_label' => $statusLabel,
            'message' => $this->buildMessage($statusKey, $statusLabel),
            'title' => $title,
            'type' => 'status_update',
            'route' => '/complaint-tracking',
        ];
    }

    /**
     * Get the FCM representation of the notification.
     */
    public function toFcm($notifiable)
    {
        $payload = $this->toArray($notifiable);

        return [
            'title' => $payload['title'],
            'body' => $payload['message'],
            'sound' => 'default',
            'data' => [
                'complaint_id' => (string) $payload['complaint_id'],
                'ticket_number' => (string) $payload['ticket_number'],
                'status' => (string) $payload['status'],
                'status_label' => (string) $payload['status_label'],
                'type' => (string) $payload['type'],
                'route' => (string) $payload['route'],
            ],
        ];
    }

    protected function statusKey(): string
    {
        $raw = $this->status;

        if ($raw === null || $raw === '') {
            $raw = $this->complaint->status ?? null;
        }

        if (is_numeric($raw)) {
            $map = Complaint::getStatusIdMap();
            return $map[(int) $raw] ?? 'unassigned';
        }

        $key = strtolower(trim((string) $raw));

        return $key === '' ? 'updated' : $key;
    }

    protected function statusLabel(string $statusKey): string
    {
        if ($this->event === 'assigned') {
            return 'Technician Assigned';
        }

        $map = Complaint::getStatuses();
        if (isset($map[$statusKey])) {
            return $map[$statusKey];
        }

        if ($statusKey === 'new') {
            return 'New';
        }

        if ($statusKey === 'closed') {
            return 'Closed';
        }

        if ($statusKey === 'updated') {
            return 'Status Updated';
        }

        return ucwords(str_replace('_', ' ', $statusKey));
    }

    protected function ticketNumber(): string
    {
        try {
            $ticket = trim((string) ($this->complaint->ticket_number ?? ''));
            if ($ticket !== '') {
                return $ticket;
            }
        } catch (\Throwable $e) {
            // Fall through to the id-based fallback.
        }

        $id = $this->complaint->id ?? null;

        return $id ? 'CMP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT) : '';
    }

    protected function complaintTitle(): string
    {
        $title = trim((string) ($this->complaint->title_display ?? ''));

        if ($title === '') {
            $title = trim((string) ($this->complaint->category_display ?? ''));
        }

        return $title === '' ? 'Your complaint' : $title;
    }

    protected function technicianSummary(): string
    {
        try {
            $employee = $this->complaint->assignedEmployee;
        } catch (\Throwable $e) {
            return '';
        }

        if (! $employee) {
            return '';
        }

        $name = trim((string) ($employee->name ?? ''));
        if ($name === '') {
            return '';
        }

        $parts = [$name];

        try {
            $designation = trim((string) optional($employee->designation)->name);
            if ($designation !== '') {
                $parts[] = '(' . $designation . ')';
            }
        } catch (\Throwable $e) {
            // Designation is optional.
        }

        $phone = trim((string) ($employee->phone ?? ''));
        if ($phone !== '') {
            $parts[] = $phone;
        }

        return implode(' ', $parts);
    }

    protected function buildMessage(string $statusKey, string $statusLabel): string
    {
        $title = $this->complaintTitle();
        $technician = $this->technicianSummary();

        if ($this->event === 'assigned' || $statusKey === 'assigned') {
            $message = $technician !== ''
                ? "{$title} has been assigned to {$technician}."
                : "{$title} has been assigned to a technician.";
        } else {
            switch ($statusKey) {
                case 'in_progress':
                    $message = $technician !== ''
                        ? "Work has started on {$title}. Technician: {$technician}."
                        : "Work has started on {$title}.";
                    break;

                case 'resolved':
                case 'closed':
                    $message = "{$title} has been addressed. Open the app to share your feedback.";
                    break;

                case 'work_performa':
                case 'maint_performa':
                    $message = "A maintenance performa is ready for {$title}. Please review it in the app.";
                    break;

                case 'product_na':
                    $message = "A required item for {$title} is not available with the store. The office will contact you.";
                    break;

                case 'un_authorized':
                    $message = "{$title} was marked as un-authorized by the office.";
                    break;

                case 'door_lock':
                    $message = "{$title} is marked as a door-lock case. The office will contact you.";
                    break;

                case 'unassigned':
                case 'new':
                    $message = "{$title} is waiting for a technician to be assigned.";
                    break;

                case 'updated':
                    $message = "{$title} was updated by the office.";
                    break;

                default:
                    $message = "{$title} has been updated. Current status: {$statusLabel}.";
                    break;
            }
        }

        $remarks = $this->cleanRemarks();
        if ($remarks !== '' && stripos($message, $remarks) === false) {
            $message .= ' Office remarks: ' . rtrim($remarks, '.') . '.';
        }

        return $this->truncate($message, 320);
    }

    protected function cleanRemarks(): string
    {
        if ($this->remarks === null) {
            return '';
        }

        $text = preg_replace('/\s+/u', ' ', $this->remarks) ?? '';

        return trim($text);
    }

    protected function truncate(string $text, int $limit): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
    }
}
