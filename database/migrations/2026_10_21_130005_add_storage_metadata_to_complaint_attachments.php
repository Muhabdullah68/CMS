<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaint_attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('complaint_attachments', 'provider')) {
                $table->string('provider', 20)->nullable()->after('file_path');
            }
            if (! Schema::hasColumn('complaint_attachments', 'original_name')) {
                $table->string('original_name')->nullable()->after('provider');
            }
            if (! Schema::hasColumn('complaint_attachments', 'mime')) {
                $table->string('mime', 100)->nullable()->after('original_name');
            }
            if (! Schema::hasColumn('complaint_attachments', 'size')) {
                $table->unsignedBigInteger('size')->nullable()->after('mime');
            }
        });
    }

    public function down(): void
    {
        Schema::table('complaint_attachments', function (Blueprint $table) {
            foreach (['provider', 'original_name', 'mime', 'size'] as $col) {
                if (Schema::hasColumn('complaint_attachments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
