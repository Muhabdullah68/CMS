<?php

namespace App\Services\Complaints;

use App\Models\City;
use App\Models\Complaint;
use App\Models\Sector;
use App\Traits\LocationFilterTrait;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the complaint filters used by both the complaints list and every
 * export surface. Keeping this in one place guarantees that a dashboard card,
 * the on-screen list and the exported file all reconcile.
 */
class ComplaintFilterService
{
    use LocationFilterTrait;

    public function apply(Builder $query, array $filters, $user): Builder
    {
        $this->filterComplaintsByLocation($query, $user);

        $value = static fn (string $key) => $filters[$key] ?? null;

        // Filter by House No.
        if (!empty($value('house_no'))) {
            $houseNo = trim((string) $value('house_no'));
            $query->whereHas('house', function ($q) use ($houseNo) {
                $q->where('house_no', 'like', "%{$houseNo}%");
            });
        }

        // Search - by house number, title or description. Numeric searches also
        // match the raw id and the formatted id (id modulo 10000).
        if (!empty($value('search'))) {
            $search = trim((string) $value('search'));
            $query->where(function ($q) use ($search) {
                $q->whereHas('house', function ($houseQuery) use ($search) {
                    $houseQuery->where('house_no', 'like', "%{$search}%");
                })
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $numericSearch = (int) $search;
                    $q->orWhere('complaints.id', $numericSearch);
                    $q->orWhereRaw('(complaints.id % 10000) = ?', [$numericSearch]);
                }
            });
        }

        // Filter by overdue status
        if (($value('filter') ?? null) === 'overdue') {
            $query->overdue();
        }

        // Filter by source (web / mobile app)
        $this->applySourceFilter($query, $filters);

        // Filter by status (single value from the list / dashboard card) and by
        // complaint_status (multi-select array from the dashboard filter box).
        // Both are applied as an intersection so a card's modal list matches the
        // card count, which already respects the dashboard filter box.
        if (!empty($value('status'))) {
            $this->applyStatusList($query, [(string) $value('status')]);
        }

        if (!empty($value('complaint_status'))) {
            $status = $value('complaint_status');
            $this->applyStatusList($query, is_array($status) ? $status : [$status]);
        }

        // Filter by approval status (through spareApprovals relationship)
        if (!empty($value('approval_status'))) {
            $approvalStatus = $value('approval_status');
            $query->whereHas('spareApprovals', function ($q) use ($approvalStatus) {
                $q->where('status', $approvalStatus);
            });
        }

        // Filter by category (handles both numeric ID and string name, supports array)
        if (!empty($value('category'))) {
            $category = $value('category');
            $categoriesArray = is_array($category) ? $category : [$category];
            $numericCategoryIds = array_filter($categoriesArray, 'is_numeric');
            $stringCategoryNames = array_filter($categoriesArray, function ($val) {
                return !is_numeric($val);
            });

            $query->where(function ($q) use ($numericCategoryIds, $stringCategoryNames) {
                if (!empty($numericCategoryIds)) {
                    $q->whereIn('complaints.category_id', $numericCategoryIds);
                }
                if (!empty($stringCategoryNames)) {
                    $q->orWhereHas('category', function ($subQ) use ($stringCategoryNames) {
                        $subQ->whereIn('name', $stringCategoryNames);
                    });
                }
            });
        }

        // Filter by sub_category_id (supports array from dashboard)
        if (!empty($value('sub_category_id'))) {
            $subCategoryId = $value('sub_category_id');
            $subCategoryIds = is_array($subCategoryId) ? $subCategoryId : [$subCategoryId];
            $query->whereIn('complaints.sub_category_id', $subCategoryIds);
        }

        // Filter by priority
        if (!empty($value('priority'))) {
            $query->where('complaints.priority', $value('priority'));
        }

        // Filter by assigned employee
        if (!empty($value('assigned_employee_id'))) {
            $query->where('complaints.assigned_employee_id', $value('assigned_employee_id'));
        }

        // Filter by city_id (GE)
        if (!empty($value('city_id'))) {
            $cityId = $value('city_id');
            $cityIds = is_array($cityId) ? $cityId : [$cityId];
            $sectorIdsForCity = Sector::whereIn('city_id', $cityIds)->pluck('id')->toArray();
            $query->where(function ($q) use ($cityIds, $sectorIdsForCity) {
                $q->whereHas('house', function ($hq) use ($cityIds, $sectorIdsForCity) {
                    $hq->where(function ($sub) use ($cityIds, $sectorIdsForCity) {
                        $sub->whereIn('city_id', $cityIds);
                        if (!empty($sectorIdsForCity)) {
                            $sub->orWhereIn('sector_id', $sectorIdsForCity);
                        }
                    });
                })
                    ->orWhere(function ($cq) use ($cityIds, $sectorIdsForCity) {
                        $cq->whereNull('complaints.house_id')
                            ->where(function ($sub) use ($cityIds, $sectorIdsForCity) {
                                $sub->whereIn('complaints.city_id', $cityIds);
                                if (!empty($sectorIdsForCity)) {
                                    $sub->orWhereIn('complaints.sector_id', $sectorIdsForCity);
                                }
                            });
                    });
            });
        }

        // Filter by sector_id (GE Nodes)
        if (!empty($value('sector_id'))) {
            $sectorId = $value('sector_id');
            $sectorIds = is_array($sectorId) ? $sectorId : [$sectorId];
            $query->where(function ($q) use ($sectorIds) {
                $q->whereHas('house', function ($hq) use ($sectorIds) {
                    $hq->whereIn('sector_id', $sectorIds);
                })->orWhere(function ($cq) use ($sectorIds) {
                    $cq->whereNull('complaints.house_id')->whereIn('complaints.sector_id', $sectorIds);
                });
            });
        }

        // Filter by CMES (cmes_id)
        if (!empty($value('cmes_id'))) {
            $cmesId = $value('cmes_id');
            $cmesIds = is_array($cmesId) ? $cmesId : [$cmesId];
            try {
                $cmeCityIds = City::whereIn('cme_id', $cmesIds)->pluck('id')->toArray();
                $cmeSectorIds = Sector::where(function ($q) use ($cmesIds, $cmeCityIds) {
                    $q->whereIn('cme_id', $cmesIds);
                    if (!empty($cmeCityIds)) {
                        $q->orWhereIn('city_id', $cmeCityIds);
                    }
                })->pluck('id')->toArray();

                if (empty($cmeCityIds) && empty($cmeSectorIds)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(function ($q) use ($cmeCityIds, $cmeSectorIds) {
                        $q->whereHas('house', function ($hq) use ($cmeCityIds, $cmeSectorIds) {
                            $hq->where(function ($sub) use ($cmeCityIds, $cmeSectorIds) {
                                if (!empty($cmeCityIds)) {
                                    $sub->whereIn('city_id', $cmeCityIds);
                                }
                                if (!empty($cmeSectorIds)) {
                                    $method = !empty($cmeCityIds) ? 'orWhereIn' : 'whereIn';
                                    $sub->{$method}('sector_id', $cmeSectorIds);
                                }
                            });
                        })
                            ->orWhere(function ($cq) use ($cmeCityIds, $cmeSectorIds) {
                                $cq->whereNull('complaints.house_id')
                                    ->where(function ($sub) use ($cmeCityIds, $cmeSectorIds) {
                                        if (!empty($cmeCityIds)) {
                                            $sub->whereIn('complaints.city_id', $cmeCityIds);
                                        }
                                        if (!empty($cmeSectorIds)) {
                                            $method = !empty($cmeCityIds) ? 'orWhereIn' : 'whereIn';
                                            $sub->{$method}('complaints.sector_id', $cmeSectorIds);
                                        }
                                    });
                            });
                    });
                }
            } catch (\Exception $e) {
                // Ignore CMES scoping if it fails.
            }
        }

        // Filter by date range (from dashboard)
        if (!empty($value('date_range'))) {
            $dateRange = $value('date_range');
            $now = now();
            switch ($dateRange) {
                case 'yesterday':
                    $query->whereDate('complaints.created_at', $now->copy()->subDay()->toDateString());
                    break;
                case 'today':
                    $query->whereDate('complaints.created_at', $now->toDateString());
                    break;
                case 'this_week':
                    $query->whereBetween('complaints.created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()]);
                    break;
                case 'last_week':
                    $query->whereBetween('complaints.created_at', [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()]);
                    break;
                case 'this_month':
                    $query->whereMonth('complaints.created_at', $now->month)
                        ->whereYear('complaints.created_at', $now->year);
                    break;
                case 'last_month':
                    $query->whereMonth('complaints.created_at', $now->copy()->subMonth()->month)
                        ->whereYear('complaints.created_at', $now->copy()->subMonth()->year);
                    break;
                case 'last_6_months':
                    $query->where('complaints.created_at', '>=', $now->copy()->subMonths(6)->startOfDay());
                    break;
                case 'custom':
                    $startDate = $filters['start_date'] ?? null;
                    $endDate = $filters['end_date'] ?? null;
                    if ($startDate && $endDate) {
                        $query->whereBetween('complaints.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                    }
                    break;
            }
        }

        // Direct date_from / date_to from the complaints list view.
        if (!empty($value('date_from'))) {
            $query->whereDate('complaints.created_at', '>=', $value('date_from'));
        }

        if (!empty($value('date_to'))) {
            $query->whereDate('complaints.created_at', '<=', $value('date_to'));
        }

        return $query;
    }

    private function applySourceFilter(Builder $query, array $filters): void
    {
        $source = $filters['source'] ?? ($filters['created_via'] ?? null);
        if ($source === null || $source === '') {
            return;
        }

        if ($source === 'app') {
            $query->where('complaints.created_via', 'app');
        } elseif ($source === 'web') {
            $query->where(function ($q) {
                $q->whereNull('complaints.created_via')
                    ->orWhere('complaints.created_via', '!=', 'app');
            });
        }
    }

    /**
     * Apply a set of status keys/ids. Every user-facing status maps to one or
     * more raw DB statuses so the combined "Maintenance Performa" status can
     * be represented by status 4 and status 5 without appearing twice.
     *
     * @param  array<int, string|int>  $statuses
     */
    private function applyStatusList(Builder $query, array $statuses): void
    {
        $ids = [];
        $keyMap = Complaint::getStatusKeyToIdMap();

        foreach ($statuses as $status) {
            foreach (Complaint::rawStatusIdsForKey((string) $status) as $id) {
                $ids[] = $id;
            }

            if (is_numeric($status) && !array_key_exists((string) $status, $keyMap)) {
                $ids[] = (int) $status;
            }
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return;
        }

        if (count($ids) === 1) {
            $query->where('complaints.status', $ids[0]);
            return;
        }

        $query->whereIn('complaints.status', $ids);
    }
}
