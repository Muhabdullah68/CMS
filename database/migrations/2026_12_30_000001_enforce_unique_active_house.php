<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarantee exactly one active row per physical house
     * (house_no + GE Group/city + GE Node/sector).
     *
     * Soft-deleted rows produce NULL and are therefore excluded from the unique
     * index, keeping historical/audit rows available without allowing a second
     * active record for the same physical house.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('houses', 'active_house_key')) {
            DB::statement(
                "ALTER TABLE `houses` ADD COLUMN `active_house_key` VARCHAR(255) "
                . "GENERATED ALWAYS AS ("
                . "IF(`deleted_at` IS NULL, "
                . "CONCAT(LOWER(TRIM(COALESCE(`house_no`, ''))), '|', `city_id`, '|', `sector_id`), "
                . "NULL)) STORED"
            );
        }

        $hasIndex = collect(DB::select("SHOW INDEX FROM `houses` WHERE `Key_name` = 'houses_active_house_key_unique'"))->isNotEmpty();
        if (! $hasIndex) {
            DB::statement('ALTER TABLE `houses` ADD UNIQUE INDEX `houses_active_house_key_unique` (`active_house_key`)');
        }
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropUnique('houses_active_house_key_unique');
            $table->dropColumn('active_house_key');
        });
    }
};
