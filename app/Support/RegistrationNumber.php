<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generates the system-wide, immutable resident registration number.
 * The format is REG-YYYY-XXXXXX (six upper-case alphanumerics).
 */
class RegistrationNumber
{
    public static function generate(): string
    {
        $year = now()->format('Y');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = sprintf('REG-%s-%s', $year, strtoupper(Str::random(6)));

            $exists = DB::table('registration_requests')->where('registration_no', $candidate)->exists()
                || DB::table('houses')->where('registration_no', $candidate)->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        // Extremely unlikely; fall back to a longer random suffix.
        return sprintf('REG-%s-%s', $year, strtoupper(Str::random(12)));
    }
}
