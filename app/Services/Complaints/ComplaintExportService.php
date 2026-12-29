<?php

namespace App\Services\Complaints;

use App\Models\Complaint;
use App\Services\Export\ComplaintPdfExporter;
use App\Services\Export\XlsxExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Builds complaint export files from the same filtered query the on-screen
 * list and dashboard cards use.
 *
 * Lookup tables (houses, cities, sectors, categories, titles, employees,
 * designations, logs) are small and are read once per export into keyed
 * arrays. The complaints table itself is streamed in chunks with lazyById(),
 * so memory stays flat and a multi-year export completes quickly without
 * hydrating eight Eloquent relations for every single row.
 */
class ComplaintExportService
{
    /** @var array<string, mixed>|null */
    private ?array $lookups = null;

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
        $lookups = $this->lookups();
        $query = $this->query($filters, $user)
            ->select('complaints.*')
            ->reorder();

        foreach ($query->lazyById(1000, 'complaints.id', 'id') as $complaint) {
            yield $this->mapRow($complaint, $lookups);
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

    public function writeXlsxToFile(array $filters, $user, string $path, ?callable $onProgress = null): int
    {
        return $this->xlsx->writeToFile(
            $path,
            $this->headers(),
            $this->rows($filters, $user),
            'Complaints',
            $onProgress
        );
    }

    /**
     * Stream PDF rows lazily so tens of thousands of records can be written
     * to a real paginated PDF without a large JSON payload or browser popup.
     *
     * @return \Generator<int, array<string, mixed>>
     */
    public function pdfRowGenerator(array $filters, $user, ?int $limit = null): \Generator
    {
        $lookups = $this->lookups();
        $query = $this->query($filters, $user)
            ->select('complaints.*')
            ->reorder();
        $written = 0;

        foreach ($query->lazyById(1000, 'complaints.id', 'id') as $complaint) {
            if ($limit !== null && $written >= $limit) {
                break;
            }
            $written++;
            $house = $lookups['houses'][$complaint->house_id] ?? null;
            $category = $lookups['categories'][$complaint->category_id] ?? null;
            $subCategory = $lookups['subCategories'][$complaint->sub_category_id] ?? null;

            yield [
                'id' => (int) $complaint->id,
                'cmp_id' => 'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
                'created_at' => $this->formatDate($complaint->created_at),
                'house_no' => $house->house_no ?? 'N/A',
                'category' => $category->name ?? ($complaint->category_id ? 'Unknown Category' : 'Uncategorized'),
                'sub_category' => $subCategory->name ?? '-',
                'type' => $this->titleDisplay($complaint, $lookups),
                'priority' => $this->formatPriority($complaint->priority),
                'description' => $complaint->description ?: 'N/A',
            ];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pdfRows(array $filters, $user, ?int $limit = null): array
    {
        return iterator_to_array($this->pdfRowGenerator($filters, $user, $limit), false);
    }

    public function writePdfToFile(
        array $filters,
        $user,
        string $path,
        string $title = 'Complaints Report',
        ?int $limit = null,
        ?callable $onProgress = null
    ): int {
        return (new ComplaintPdfExporter())->writeToFile(
            $path,
            $title,
            $this->pdfRowGenerator($filters, $user, $limit),
            $onProgress
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function lookups(): array
    {
        if ($this->lookups !== null) {
            return $this->lookups;
        }

        $logs = DB::table('complaint_logs')->orderBy('id')->get()->groupBy('complaint_id');

        return $this->lookups = [
            'houses' => DB::table('houses')->get()->keyBy('id'),
            'cities' => DB::table('cities')->get()->keyBy('id'),
            'sectors' => DB::table('sectors')->get()->keyBy('id'),
            'cmes' => DB::table('cmes')->get()->keyBy('id'),
            'categories' => DB::table('complaint_categories')->get()->keyBy('id'),
            'subCategories' => DB::table('sub_categories')->get()->keyBy('id'),
            'titles' => DB::table('complaint_titles')->get()->keyBy('id'),
            'employees' => DB::table('employees')->get()->keyBy('id'),
            'designations' => DB::table('designations')->get()->keyBy('id'),
            'logs' => $logs,
        ];
    }

    /**
     * @param  array<string, mixed>  $lookups
     * @return array<int, mixed>
     */
    private function mapRow(Complaint $complaint, array $lookups): array
    {
        $employees = $lookups['employees'];
        $logs = $lookups['logs'][$complaint->id] ?? collect();

        $registeredBy = 'Staff';
        $createdLog = $logs->firstWhere('action', 'created');
        if ($createdLog) {
            $remarks = (string) ($createdLog->remarks ?? '');
            if (str_contains($remarks, 'created by ')) {
                $registeredBy = trim(str_replace('Complaint created by ', '', $remarks));
            } elseif (str_contains($remarks, 'registered via App by ')) {
                $registeredBy = trim(str_replace('Complaint registered via App by ', '', $remarks));
            } else {
                $registeredBy = $employees[$createdLog->action_by]->name ?? 'Staff';
            }
        }

        $statusChangedBy = '-';
        $statusLog = $logs->whereIn('action', ['status_changed', 'resolved', 'closed'])->last();
        if ($statusLog) {
            $remarks = (string) ($statusLog->remarks ?? '');
            if (str_contains($remarks, ' by ')) {
                $parts = explode(' by ', $remarks);
                $afterBy = end($parts);
                $cleanParts = explode('. Remarks:', $afterBy);
                $statusChangedBy = trim($cleanParts[0]);
            } else {
                $actionBy = $employees[$statusLog->action_by] ?? null;
                $statusChangedBy = $actionBy->name ?? $actionBy->username ?? 'Staff';
            }
        }

        $empName = 'Unassigned';
        $assigned = $employees[$complaint->assigned_employee_id] ?? null;
        if ($assigned) {
            $empName = $assigned->name ?? 'Unassigned';
            $designation = $lookups['designations'][$assigned->designation_id] ?? null;
            $designationName = $designation->name ?? null;
            if ($designationName && $designationName !== 'N/A') {
                $empName .= " ({$designationName})";
            }
        }

        $city = $lookups['cities'][$complaint->city_id] ?? null;
        $sector = $lookups['sectors'][$complaint->sector_id] ?? null;
        $cmesName = $lookups['cmes'][$city->cme_id ?? null]->name
            ?? $lookups['cmes'][$sector->cme_id ?? null]->name
            ?? 'N/A';

        $house = $lookups['houses'][$complaint->house_id] ?? null;
        $category = $lookups['categories'][$complaint->category_id] ?? null;

        return [
            'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
            $this->formatDate($complaint->created_at),
            $complaint->created_via === 'app' ? 'Mobile App' : 'Web',
            $cmesName,
            $city->name ?? 'N/A',
            $sector->name ?? 'N/A',
            $house->house_no ?? 'N/A',
            $house->name ?? 'N/A',
            (string) ($house->phone ?? 'N/A'),
            $house->address ?? 'N/A',
            $category->name ?? ($complaint->category_id ? 'Unknown Category' : 'Uncategorized'),
            $lookups['subCategories'][$complaint->sub_category_id]->name ?? '-',
            $this->titleDisplay($complaint, $lookups),
            $this->formatPriority($complaint->priority),
            $registeredBy,
            Complaint::labelForKey((string) $complaint->status),
            $statusChangedBy,
            $empName,
            $this->formatDate($complaint->closed_at),
            $complaint->description ?: 'N/A',
        ];
    }

    /**
     * @param  array<string, mixed>  $lookups
     */
    private function titleDisplay(Complaint $complaint, array $lookups): string
    {
        $raw = $complaint->title;
        if (!empty($raw) && strtolower(trim((string) $raw)) !== 'other') {
            return (string) $raw;
        }

        $relTitle = $lookups['titles'][$complaint->complaint_title_id]->title ?? null;
        if (!empty($relTitle) && strtolower(trim((string) $relTitle)) !== 'other') {
            return (string) $relTitle;
        }

        return !empty($raw) ? (string) $raw : 'N/A';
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
