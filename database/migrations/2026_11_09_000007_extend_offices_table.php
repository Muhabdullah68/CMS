<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offices', function (Blueprint $table) {
            if (! Schema::hasColumn('offices', 'cme_id')) {
                $table->unsignedBigInteger('cme_id')->nullable()->index()->after('office_name');
            }
            if (! Schema::hasColumn('offices', 'city_id')) {
                $table->unsignedBigInteger('city_id')->nullable()->index()->after('cme_id');
            }
            if (! Schema::hasColumn('offices', 'sector_id')) {
                $table->unsignedBigInteger('sector_id')->nullable()->index()->after('city_id');
            }
            if (! Schema::hasColumn('offices', 'status')) {
                $table->tinyInteger('status')->default(1)->index()->after('sector_id');
            }
            if (! Schema::hasColumn('offices', 'created_at')) {
                $table->timestamps();
            }
        });

        // The complaint offices already exist as sectors in the imported data.
        // Copy them into the offices catalogue so the admin can assign one when
        // approving a registration.
        $now = now();
        $sectors = DB::table('sectors')
            ->where('status', 1)
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('id')
            ->get();

        foreach ($sectors as $sector) {
            $exists = DB::table('offices')
                ->where('office_name', $sector->name)
                ->where('city_id', $sector->city_id)
                ->where('sector_id', $sector->id)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('offices')->insert([
                'office_name' => $sector->name,
                'cme_id' => $sector->cme_id,
                'city_id' => $sector->city_id,
                'sector_id' => $sector->id,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('offices', function (Blueprint $table) {
            $table->dropColumn(['cme_id', 'city_id', 'sector_id', 'status', 'created_at', 'updated_at']);
        });
    }
};
