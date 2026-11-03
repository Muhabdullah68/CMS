<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            return;
        }

        Schema::create('orders', function (Blueprint $table) {
            $table->increments('id');
            $table->dateTime('issued_date')->nullable();
            $table->unsignedInteger('complain_id')->nullable()->index();
            $table->string('issued_products')->nullable();
            $table->string('issued_qty')->nullable();
            $table->string('description')->nullable();
            $table->integer('status')->default(0);
            $table->string('issued_by', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
