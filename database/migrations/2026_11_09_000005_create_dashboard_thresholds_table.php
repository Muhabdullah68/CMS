<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dashboard_thresholds')) {
            return;
        }

        Schema::create('dashboard_thresholds', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 20)->index();
            $table->string('entity_name', 120);
            $table->decimal('threshold_percentage', 5, 2)->default(85);
            $table->timestamps();

            $table->unique(['entity_type', 'entity_name'], 'dashboard_thresholds_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_thresholds');
    }
};
