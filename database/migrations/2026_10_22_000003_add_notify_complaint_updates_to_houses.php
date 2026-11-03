<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('houses', 'notify_complaint_updates')) {
            return;
        }

        Schema::table('houses', function (Blueprint $table) {
            $table->boolean('notify_complaint_updates')->default(true);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('houses', 'notify_complaint_updates')) {
            return;
        }

        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn('notify_complaint_updates');
        });
    }
};
