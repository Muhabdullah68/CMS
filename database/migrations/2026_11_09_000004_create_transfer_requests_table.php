<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transfer_requests')) {
            return;
        }

        Schema::create('transfer_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('house_id')->index();
            $table->unsignedBigInteger('from_unit_id')->nullable()->index();
            $table->unsignedBigInteger('to_unit_id')->nullable()->index();
            $table->unsignedBigInteger('to_city_id')->nullable();
            $table->unsignedBigInteger('to_sector_id')->nullable();
            $table->unsignedBigInteger('to_office_id')->nullable();
            $table->string('to_house_no', 150)->nullable();
            $table->string('status', 20)->default('completed')->index();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_requests');
    }
};
