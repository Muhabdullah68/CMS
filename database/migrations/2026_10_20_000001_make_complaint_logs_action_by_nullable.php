<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Complaints submitted from the mobile app are logged by a House (not an
     * employee), so there is no employee id to store in action_by. Make the
     * column nullable so app-originated log entries can be persisted.
     */
    public function up(): void
    {
        Schema::table('complaint_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('action_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('complaint_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('action_by')->nullable(false)->change();
        });
    }
};
