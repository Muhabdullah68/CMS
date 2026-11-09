<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('registration_requests', 'registration_no')) {
                $table->string('registration_no', 32)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('registration_requests', 'cnic')) {
                $table->string('cnic', 13)->nullable()->index()->after('phone');
            }
            if (! Schema::hasColumn('registration_requests', 'mobile_primary')) {
                $table->string('mobile_primary', 20)->nullable()->index()->after('cnic');
            }
            if (! Schema::hasColumn('registration_requests', 'mobile_secondary')) {
                $table->string('mobile_secondary', 20)->nullable()->after('mobile_primary');
            }
            if (! Schema::hasColumn('registration_requests', 'p_no')) {
                $table->string('p_no', 30)->nullable()->after('mobile_secondary');
            }
            if (! Schema::hasColumn('registration_requests', 'rank')) {
                $table->string('rank', 50)->nullable()->after('p_no');
            }
            if (! Schema::hasColumn('registration_requests', 'unit_name')) {
                $table->string('unit_name', 100)->nullable()->after('rank');
            }
            if (! Schema::hasColumn('registration_requests', 'house_no')) {
                $table->string('house_no', 150)->nullable()->after('unit_name');
            }
            if (! Schema::hasColumn('registration_requests', 'city_id')) {
                $table->unsignedBigInteger('city_id')->nullable()->after('house_no');
            }
            if (! Schema::hasColumn('registration_requests', 'sector_id')) {
                $table->unsignedBigInteger('sector_id')->nullable()->after('city_id');
            }
            if (! Schema::hasColumn('registration_requests', 'office_id')) {
                $table->unsignedBigInteger('office_id')->nullable()->after('sector_id');
            }
            if (! Schema::hasColumn('registration_requests', 'unit_id')) {
                $table->unsignedBigInteger('unit_id')->nullable()->after('office_id');
            }
            if (! Schema::hasColumn('registration_requests', 'assigned_by')) {
                $table->unsignedBigInteger('assigned_by')->nullable()->after('unit_id');
            }
            if (! Schema::hasColumn('registration_requests', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable()->after('assigned_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->dropColumn([
                'registration_no',
                'cnic',
                'mobile_primary',
                'mobile_secondary',
                'p_no',
                'rank',
                'unit_name',
                'house_no',
                'city_id',
                'sector_id',
                'office_id',
                'unit_id',
                'assigned_by',
                'assigned_at',
            ]);
        });
    }
};
