<?php

namespace App\Services\Export;

use Illuminate\Support\Facades\DB;

/**
 * Export capacity derived from the actual complaint history: the full dataset
 * (or average complaints per active year + a 5,000-row buffer), with a
 * 10,000-row floor and a configurable hard ceiling. Both PDF and Excel buttons
 * advertise this number.
 */
class ComplaintExportLimit
{
    public const ANNUAL_BUFFER = 5000;

    public const MIN_LIMIT = 10000;

    public const HARD_CEILING = 1000000;

    public static function yearlyAverage(): int
    {
        $rows = DB::table('complaints')
            ->selectRaw('YEAR(created_at) as yr, COUNT(*) as total')
            ->whereNotNull('created_at')
            ->groupBy('yr')
            ->pluck('total');

        if ($rows->isEmpty()) {
            return 0;
        }

        return (int) ceil($rows->sum() / $rows->count());
    }

    public static function totalComplaints(): int
    {
        return (int) DB::table('complaints')->count();
    }

    public static function rowLimit(): int
    {
        try {
            $ceiling = (int) env('COMPLAINT_EXPORT_MAX_LIMIT', self::HARD_CEILING);

            return min(
                $ceiling > 0 ? $ceiling : self::HARD_CEILING,
                max(
                    self::MIN_LIMIT,
                    self::totalComplaints(),
                    self::yearlyAverage() + self::ANNUAL_BUFFER
                )
            );
        } catch (\Throwable $e) {
            return max(self::MIN_LIMIT, self::ANNUAL_BUFFER);
        }
    }
}
