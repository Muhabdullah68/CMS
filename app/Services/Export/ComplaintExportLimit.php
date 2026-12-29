<?php

namespace App\Services\Export;

use Illuminate\Support\Facades\DB;

/**
 * Export capacity derived from the actual complaint history:
 * average complaints per active year + a 5,000-row buffer, with a 10,000-row
 * floor. Both PDF and Excel buttons advertise this number.
 */
class ComplaintExportLimit
{
    public const ANNUAL_BUFFER = 5000;

    public const MIN_LIMIT = 10000;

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

    public static function rowLimit(): int
    {
        try {
            return max(self::MIN_LIMIT, self::yearlyAverage() + self::ANNUAL_BUFFER);
        } catch (\Throwable $e) {
            return max(self::MIN_LIMIT, self::ANNUAL_BUFFER);
        }
    }
}
