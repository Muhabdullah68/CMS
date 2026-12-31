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

        foreach ($this->rawQuery($filters, $user)->lazyById(1000, 'id') as $complaint) {
            yield $this->mapRow($complaint, $lookups);
        }
    }

    /**
     * Same filters as the on-screen list, but on the base query builder so
     * chunking returns lightweight stdClass rows instead of full Eloquent
     * models.
     */
    private function rawQuery(array $filters, $user): \Illuminate\Database\Query\Builder
    {
        return $this->query($filters, $user)
            ->getQuery()
            ->select('complaints.*')
            ->reorder();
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
        $written = 0;

        foreach ($this->rawQuery($filters, $user)->lazyById(1000, 'id') as $complaint) {
            if ($limit !== null && $written >= $limit) {
                break;
            }
            $written++;
            $house = $lookups['houses'][$complaint->house_id] ?? null;
            $unit = $lookups['units'][$complaint->unit_id] ?? null;
            $category = $lookups['categories'][$complaint->category_id] ?? null;
            $subCategory = $lookups['subCategories'][$complaint->sub_category_id] ?? null;

            yield [
                'id' => (int) $complaint->id,
                'cmp_id' => 'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
                'created_at' => $this->formatDate($complaint->created_at),
                'house_no' => $unit->house_no ?? $house->house_no ?? 'N/A',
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

        $employees = DB::table('employees')->get()->keyBy('id');
        $cities = DB::table('cities')->get()->keyBy('id');
        $sectors = DB::table('sectors')->get()->keyBy('id');
        $cmes = DB::table('cmes')->get()->keyBy('id');

        // Reduce complaint_logs to two small per-complaint maps once, instead
        // of scanning collections inside the per-row loop.
        $registeredBy = [];
        $statusChangedBy = [];
        foreach (DB::table('complaint_logs')->orderBy('id')->get() as $log) {
            $complaintId = (int) $log->complaint_id;

            if ($log->action === 'created' && !isset($registeredBy[$complaintId])) {
                $remarks = (string) ($log->remarks ?? '');
                if (str_contains($remarks, 'created by ')) {
                    $registeredBy[$complaintId] = trim(str_replace('Complaint created by ', '', $remarks));
                } elseif (str_contains($remarks, 'registered via App by ')) {
                    $registeredBy[$complaintId] = trim(str_replace('Complaint registered via App by ', '', $remarks));
                } else {
                    $registeredBy[$complaintId] = $employees[$log->action_by]->name ?? 'Staff';
                }
            }

            if (in_array($log->action, ['status_changed', 'resolved', 'closed'], true)) {
                $remarks = (string) ($log->remarks ?? '');
                if (str_contains($remarks, ' by ')) {
                    $parts = explode(' by ', $remarks);
                    $afterBy = end($parts);
                    $cleanParts = explode('. Remarks:', $afterBy);
                    $statusChangedBy[$complaintId] = trim($cleanParts[0]);
                } else {
                    $actionBy = $employees[$log->action_by] ?? null;
                    $statusChangedBy[$complaintId] = $actionBy->name ?? $actionBy->username ?? 'Staff';
                }
            }
        }

        $cmeByCity = [];
        foreach ($cities as $city) {
            if (isset($cmes[$city->cme_id])) {
                $cmeByCity[$city->id] = $cmes[$city->cme_id]->name;
            }
        }
        $cmeBySector = [];
        foreach ($sectors as $sector) {
            if (isset($cmes[$sector->cme_id])) {
                $cmeBySector[$sector->id] = $cmes[$sector->cme_id]->name;
            }
        }

        return $this->lookups = [
            'houses' => DB::table('houses')->get()->keyBy('id'),
            'units' => DB::table('house_units')->get()->keyBy('id'),
            'cities' => $cities,
            'sectors' => $sectors,
            'cmes' => $cmes,
            'cmeByCity' => $cmeByCity,
            'cmeBySector' => $cmeBySector,
            'categories' => DB::table('complaint_categories')->get()->keyBy('id'),
            'subCategories' => DB::table('sub_categories')->get()->keyBy('id'),
            'titles' => DB::table('complaint_titles')->get()->keyBy('id'),
            'employees' => $employees,
            'designations' => DB::table('designations')->get()->keyBy('id'),
            'registeredBy' => $registeredBy,
            'statusChangedBy' => $statusChangedBy,
        ];
    }

    /**
     * @param  array<string, mixed>  $lookups
     * @return array<int, mixed>
     */
    private function mapRow(object $complaint, array $lookups): array
    {
        $employees = $lookups['employees'];

        $registeredBy = $lookups['registeredBy'][(int) $complaint->id] ?? 'Staff';
        $statusChangedBy = $lookups['statusChangedBy'][(int) $complaint->id] ?? '-';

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
        $cmesName = $lookups['cmeByCity'][$complaint->city_id]
            ?? $lookups['cmeBySector'][$complaint->sector_id]
            ?? 'N/A';

        $house = $lookups['houses'][$complaint->house_id] ?? null;
        $unit = $lookups['units'][$complaint->unit_id] ?? null;
        $category = $lookups['categories'][$complaint->category_id] ?? null;

        return [
            'CMP-' . str_pad((string) ($complaint->complaint_id ?? $complaint->id), 4, '0', STR_PAD_LEFT),
            $this->formatDate($complaint->created_at),
            $complaint->created_via === 'app' ? 'Mobile App' : 'Web',
            $cmesName,
            $city->name ?? 'N/A',
            $sector->name ?? 'N/A',
            $unit->house_no ?? $house->house_no ?? 'N/A',
            $house->name ?? 'N/A',
            (string) ($house->phone ?? 'N/A'),
            $house->address ?? 'N/A',
            $category->name ?? ($complaint->category_id ? 'Unknown Category' : 'Uncategorized'),
            $lookups['subCategories'][$complaint->sub_category_id]->name ?? '-',
            $this->titleDisplay($complaint, $lookups),
            $this->formatPriority($complaint->priority),
            $registeredBy,
            self::statusLabel($complaint->status),
            $statusChangedBy,
            $empName,
            $this->formatDate($complaint->closed_at),
            $complaint->description ?: 'N/A',
        ];
    }

    /**
     * @param  array<string, mixed>  $lookups
     */
    private function titleDisplay(object $complaint, array $lookups): string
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

        if ($value instanceof \DateTimeInterface) {
            return $value->timezone('Asia/Karachi')->format('M d, Y H:i:s');
        }

        // Query-builder timestamps are raw UTC strings (app timezone = UTC).
        // Pakistan has no DST, so +5 hours matches Carbon's Asia/Karachi output.
        $timestamp = strtotime((string) $value . ' UTC');

        return $timestamp === false ? (string) $value : gmdate('M d, Y H:i:s', $timestamp + 18000);
    }

    /**
     * Match the Complaint model's status accessor + labelForKey() for either
     * a raw integer status (query builder) or a status key (Eloquent model).
     */
    private static function statusLabel($raw): string
    {
        static $labels = null;
        if ($labels === null) {
            $labels = [];
            foreach (Complaint::getStatusIdMap() as $id => $key) {
                $labels[$id] = Complaint::labelForKey($key);
            }
        }

        if (is_numeric($raw)) {
            return $labels[(int) $raw] ?? 'Unassigned';
        }

        return Complaint::labelForKey((string) $raw);
    }

    private function formatPriority($priority): string
    {
        $value = strtolower(trim((string) $priority));

        return in_array($value, ['emergency', 'urgent', 'high'], true) ? 'Emergency' : 'Normal';
    }
}
