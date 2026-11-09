<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('complaints', 'unit_id')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->unsignedBigInteger('unit_id')->nullable()->after('house_id');
            });
        }

        DB::statement('
            UPDATE complaints c
            INNER JOIN houses h ON h.id = c.house_id
            SET c.unit_id = h.current_unit_id
            WHERE c.unit_id IS NULL AND h.current_unit_id IS NOT NULL
        ');

        Schema::table('complaints', function (Blueprint $table) {
            $table->index('unit_id');
            $table->index(['unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex(['unit_id']);
            $table->dropIndex(['unit_id', 'status']);
            $table->dropColumn('unit_id');
        });
    }
};
