<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('complaint_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('complaint_id');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->string('submitted_by', 255)->nullable();
            $table->unsignedBigInteger('house_id')->nullable();

            // Overall rating
            $table->enum('overall_rating', ['good', 'satisfied', 'poor', 'excellent', 'average', 'fair'])->nullable();
            $table->integer('rating_score')->nullable()->comment('1-5 rating scale');

            // Specific criteria ratings
            $table->enum('service_quality', ['good', 'satisfied', 'poor', 'excellent', 'average', 'fair'])->nullable();
            $table->enum('response_time', ['good', 'satisfied', 'poor', 'excellent', 'average', 'fair'])->nullable();
            $table->enum('resolution_quality', ['good', 'satisfied', 'poor', 'excellent', 'average', 'fair'])->nullable();
            $table->enum('staff_behavior', ['good', 'satisfied', 'poor', 'excellent', 'average', 'fair'])->nullable();

            // Comments and notes
            $table->text('comments')->nullable()->comment('Client feedback comments');
            $table->text('remarks')->nullable()->comment('Staff internal notes');

            // Metadata
            $table->timestamp('feedback_date')->nullable()->comment('When client provided feedback');
            $table->timestamp('entered_at')->useCurrent()->comment('When staff entered in system');

            $table->timestamps();
            $table->softDeletes();

            // Performance indexes
            $table->index('complaint_id');
            $table->index('house_id');
            $table->index('entered_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaint_feedbacks');
    }
};
