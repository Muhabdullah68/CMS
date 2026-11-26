<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data required by the new mobile registration / dashboard behaviour.
 *
 * Kept in a seeder (not a migration) so it can be re-run safely on an
 * existing database without touching complaint or house rows.
 */
class AppFeatureSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCategoryHelp();
        $this->seedDashboardThresholds();
    }

    private function seedCategoryHelp(): void
    {
        $help = [
            'B&R' => 'Building & Repair works: masonry, paint, cement, plaster, sanitary, plumbing and general civil repairs.',
            'E&M' => 'Electrical & Mechanical works: lights, fans, sockets, geysers, stoves, gas and water supply repairs.',
            'F&S' => 'Furniture & Stores: furniture repair, re-cushioning, upholstering, carpentry and store items.',
        ];

        foreach ($help as $name => $description) {
            DB::table('complaint_categories')
                ->where('name', $name)
                ->update(['description' => $description, 'updated_at' => now()]);
        }

        $titles = [
            'B&R' => ['Paint / Whitewash', 'Cement / Plaster', 'Sanitary Fittings'],
            'E&M' => ['Lights / Fixtures', 'Geyser Repair', 'Stove Repair'],
            'F&S' => ['Furniture Repair', 'Re-cushioning', 'Upholstering', 'Carpenter Required', 'Polish / Touch-up', 'Store Item Replacement'],
        ];

        foreach ($titles as $categoryName => $categoryTitles) {
            $categoryId = DB::table('complaint_categories')->where('name', $categoryName)->value('id');
            if (! $categoryId) {
                continue;
            }

            foreach ($categoryTitles as $title) {
                DB::table('complaint_titles')->updateOrInsert(
                    ['category_id' => $categoryId, 'title' => $title],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    private function seedDashboardThresholds(): void
    {
        $cmes = [
            'CMES ISLD/LHR' => 75,
            'CMES COMPAK' => 90,
            'CMES COMKAR' => 75,
            'CMES COMLOG' => 90,
            'CMES COMCOAST' => 90,
            'CMES ORMARA' => 90,
        ];

        $ges = [
            'GE Maint Isld' => 75,
            'GE Const Lhr' => 90,
            'GE Fleet' => 90,
            'AGE Mehran' => 90,
            'GE Turbat' => 90,
            'GE South' => 75,
            'GE East' => 75,
            'GE Karsaz' => 75,
            'AGE Maint Manora' => 75,
            'GE Const Manora' => 75,
            'GE Eastern Garrison KCI' => 90,
            'GE Maint Ormara' => 90,
            'GE Const I Ormara' => 90,
            'GE Const II Ormara' => 90,
            'AGE Maint GWD' => 90,
            'GE Comwest GWD' => 90,
            'GE Log' => 75,
            'AGE Maripur' => 75,
        ];

        foreach (['cmes' => $cmes, 'ge' => $ges] as $type => $rows) {
            foreach ($rows as $name => $threshold) {
                DB::table('dashboard_thresholds')->updateOrInsert(
                    ['entity_type' => $type, 'entity_name' => $name],
                    ['threshold_percentage' => $threshold, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
