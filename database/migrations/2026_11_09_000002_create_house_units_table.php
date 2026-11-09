<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('house_units')) {
            Schema::create('house_units', function (Blueprint $table) {
                $table->id();
                $table->string('house_no', 150);
                $table->unsignedBigInteger('city_id')->nullable();
                $table->unsignedBigInteger('sector_id')->nullable();
                $table->unsignedBigInteger('office_id')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_occupied')->default(false);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['house_no', 'city_id', 'sector_id'], 'house_units_location_unique');
                $table->index('city_id');
                $table->index('sector_id');
                $table->index('office_id');
                $table->index('is_occupied');
            });
        }

        $now = now();

        // One physical unit per distinct (house_no, city, sector) already in use.
        DB::table('houses')
            ->select('house_no', 'city_id', 'sector_id')
            ->whereNotNull('house_no')
            ->where('house_no', '!=', '')
            ->whereNotNull('city_id')
            ->whereNotNull('sector_id')
            ->groupBy('house_no', 'city_id', 'sector_id')
            ->orderBy('house_no')
            ->chunk(500, function ($rows) use ($now) {
                $insert = [];
                foreach ($rows as $row) {
                    $exists = DB::table('house_units')
                        ->where('house_no', $row->house_no)
                        ->where('city_id', $row->city_id)
                        ->where('sector_id', $row->sector_id)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $insert[] = [
                        'house_no' => $row->house_no,
                        'city_id' => $row->city_id,
                        'sector_id' => $row->sector_id,
                        'is_occupied' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! empty($insert)) {
                    DB::table('house_units')->insert($insert);
                }
            });

        // Link each existing house to its unit.
        DB::table('houses')
            ->whereNull('current_unit_id')
            ->whereNotNull('house_no')
            ->orderBy('id')
            ->chunkById(500, function ($houses) {
                foreach ($houses as $house) {
                    $unitId = DB::table('house_units')
                        ->where('house_no', $house->house_no)
                        ->where('city_id', $house->city_id)
                        ->where('sector_id', $house->sector_id)
                        ->value('id');

                    if ($unitId) {
                        DB::table('houses')->where('id', $house->id)->update([
                            'current_unit_id' => $unitId,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('house_units');
    }
};
