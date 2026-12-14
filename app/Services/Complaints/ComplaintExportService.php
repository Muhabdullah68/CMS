<?php

namespace App\Services\Complaints;

use App\Models\Complaint;
use App\Services\Export\XlsxExporter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds complaint export files from the same filtered query the on-screen
 * list and dashboard cards use.
 */
class ComplaintExportService
{
    public function __construct(
        private ComplaintFilterService $filters,
        private XlsxExporter $xlsx
    ) {
    }

    public function query(array $filters, $user): Builder
    {
        $query = Complaint::query();
        $this->filters->apply($query, $filters, $user);

        return $query;
    }

    public function count(array $filters, $user): int
    {
        return (clone $this->query($filters, $user))->count();
    }

    /**
     * @return array<int, string>
     */
    public function headers(): array
    {
        return [
            'CMP-ID',
            'Reg. Date/Time',
            'Source',
            'CMES',
            'GE Group',
            'GE Node',
            'House No.',
            'Complainant Name',
            'Phone',
            'Address',
            'Category',
            'Sub Category',
            'Type',
            'Priority',
            'Registered By',
            'Status',
            'Changed By',
            'Assigned Employee',
            'Addressed Time',
            'Description',
        ];
    }

    /**
     * Yield fully formatted export rows without loading the full result set.
     *
     * @return \Generator<int, array<int, mixed>>
     */
    public function rows(array $filters, $user): \Generator
    {
        $query = $this->query($filters, $user)
            ->with([
                'house',
                'category',
                'subCategory',
                'complaintTitle',
                'city.cme',
                'sector.cme',
                'assignedEmployee.designation',
                'logs.actionBy',
            ])
            ->reorder();

        foreach ($query->lazyById(500, 'complaints.id', 'id') as $complaint) {
            yield $this->mapRow($complaint);
        }
    }

    public function downloadXlsx(array $filters, $user, ?string $filename = null): void
    {
        $filename ??= 'complaints_export_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        $this->xlsx->download(
            $filename,
            $this->headers(),
            $this->rows($filters, $user),
            'Complaints'
        );
    }

    public function writeXlsxToFile(array $filters, $user, string $path): int
    {
        return $this->xlsx->writeToFile(
            $path,
            $this->headers(),
            $this->rows($filters, $user),
            'Complaints'
        );
    }

    /**
     * Rows used by the client-side PDF renderer. Callers must enforce the
     * PDF row cap before calling this.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pdfRows(array $filters, $user): array
    {
        $rows = [];

        $query = $this->query($filters, $user)
            ->with(['house', 'category', 'subCategory', 'complaintTitle', 'city.cme', 'sector.cme'])
            ->reorder();

        foreach ($query->lazyById(500, 'complaints.id', 'id') as $complaint) {
            $rows[] = [
                'id' => (int) $complaint->id,
                'cmp_id' => 'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
                'created_at' => $this->formatDate($complaint->created_at),
                'house_no' => $complaint->house->house_no ?? 'N/A',
                'category' => $complaint->getCategoryDisplayAttribute() ?? 'N/A',
                'sub_category' => $complaint->subCategory->name ?? '-',
                'type' => $complaint->getTitleDisplayAttribute(),
                'priority' => $this->formatPriority($complaint->priority),
                'description' => $complaint->description ?: 'N/A',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, mixed>
     */
    private function mapRow(Complaint $complaint): array
    {
        $registeredBy = 'Staff';
        $createdLog = $complaint->logs ? $complaint->logs->where('action', 'created')->first() : null;
        if ($createdLog) {
            if (str_contains((string) $createdLog->remarks, 'created by ')) {
                $registeredBy = trim(str_replace('Complaint created by ', '', (string) $createdLog->remarks));
            } elseif (str_contains((string) $createdLog->remarks, 'registered via App by ')) {
                $registeredBy = trim(str_replace('Complaint registered via App by ', '', (string) $createdLog->remarks));
            } else {
                $registeredBy = $createdLog->actionBy->name ?? 'Staff';
            }
        }

        $statusChangedBy = '-';
        $statusLog = $complaint->logs ? $complaint->logs->whereIn('action', ['status_changed', 'resolved', 'closed'])->last() : null;
        if ($statusLog) {
            if (str_contains((string) $statusLog->remarks, ' by ')) {
                $parts = explode(' by ', (string) $statusLog->remarks);
                $afterBy = end($parts);
                $cleanParts = explode('. Remarks:', $afterBy);
                $statusChangedBy = trim($cleanParts[0]);
            } else {
                $statusChangedBy = $statusLog->actionBy->name ?? $statusLog->actionBy->username ?? 'Staff';
            }
        }

        $empName = $complaint->assignedEmployee?->name ?? 'Unassigned';
        if ($complaint->assignedEmployee && $complaint->assignedEmployee->designation) {
            $designationName = $complaint->assignedEmployee->designation->name ?? $complaint->assignedEmployee->designation;
            if ($designationName && $designationName !== 'N/A') {
                $empName .= " ({$designationName})";
            }
        }

        $cmesName = $complaint->city?->cme?->name ?? $complaint->sector?->cme?->name ?? 'N/A';

        return [
            'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
            $this->formatDate($complaint->created_at),
            $complaint->source_label,
            $cmesName,
            $complaint->city->name ?? 'N/A',
            $complaint->sector->name ?? 'N/A',
            $complaint->house->house_no ?? 'N/A',
            $complaint->house->name ?? 'N/A',
            (string) ($complaint->house->phone ?? 'N/A'),
            $complaint->house->address ?? 'N/A',
            $complaint->getCategoryDisplayAttribute() ?? 'N/A',
            $complaint->subCategory->name ?? '-',
            $complaint->complaintTitle->title ?? $complaint->title ?? 'N/A',
            $this->formatPriority($complaint->priority),
            $registeredBy,
            $complaint->status_display,
            $statusChangedBy,
            $empName,
            $this->formatDate($complaint->closed_at),
            $complaint->description ?: 'N/A',
        ];
    }

    private function formatDate($value): string
    {
        if (empty($value)) {
            return '-';
        }

        return $value instanceof \DateTimeInterface
            ? $value->timezone('Asia/Karachi')->format('M d, Y H:i:s')
            : (string) $value;
    }

    private function formatPriority($priority): string
    {
        $value = strtolower(trim((string) $priority));

        return in_array($value, ['emergency', 'urgent', 'high'], true) ? 'Emergency' : 'Normal';
    }
}
