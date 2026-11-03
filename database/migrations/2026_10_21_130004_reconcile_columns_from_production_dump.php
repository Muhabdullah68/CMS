<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            if (! Schema::hasColumn('complaints', 'migration_id')) {
                $table->unsignedBigInteger('migration_id')->nullable()->index();
            }
            if (! Schema::hasColumn('complaints', 'reporter_name')) {
                $table->string('reporter_name')->nullable()->after('title');
            }
            if (! Schema::hasColumn('complaints', 'reporter_phone')) {
                $table->string('reporter_phone')->nullable()->after('reporter_name');
            }
            if (! Schema::hasColumn('complaints', 'reporter_address')) {
                $table->string('reporter_address')->nullable()->after('reporter_phone');
            }
            if (! Schema::hasColumn('complaints', 'reporter_email')) {
                $table->string('reporter_email')->nullable()->after('reporter_address');
            }
        });

        Schema::table('complaint_feedbacks', function (Blueprint $table) {
            if (! Schema::hasColumn('complaint_feedbacks', 'reporter_name')) {
                $table->string('reporter_name')->nullable()->after('complaint_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            foreach (['migration_id', 'reporter_name', 'reporter_phone', 'reporter_address', 'reporter_email'] as $col) {
                if (Schema::hasColumn('complaints', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('complaint_feedbacks', function (Blueprint $table) {
            if (Schema::hasColumn('complaint_feedbacks', 'reporter_name')) {
                $table->dropColumn('reporter_name');
            }
        });
    }
};
