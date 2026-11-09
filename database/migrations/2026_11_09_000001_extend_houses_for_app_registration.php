<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            if (! Schema::hasColumn('houses', 'registration_no')) {
                $table->string('registration_no', 32)->nullable()->unique()->after('username');
            }
            if (! Schema::hasColumn('houses', 'cnic')) {
                $table->string('cnic', 13)->nullable()->index()->after('phone');
            }
            if (! Schema::hasColumn('houses', 'mobile_primary')) {
                $table->string('mobile_primary', 20)->nullable()->index()->after('cnic');
            }
            if (! Schema::hasColumn('houses', 'mobile_secondary')) {
                $table->string('mobile_secondary', 20)->nullable()->after('mobile_primary');
            }
            if (! Schema::hasColumn('houses', 'p_no')) {
                $table->string('p_no', 30)->nullable()->after('mobile_secondary');
            }
            if (! Schema::hasColumn('houses', 'rank')) {
                $table->string('rank', 50)->nullable()->after('p_no');
            }
            if (! Schema::hasColumn('houses', 'unit_name')) {
                $table->string('unit_name', 100)->nullable()->after('rank');
            }
            if (! Schema::hasColumn('houses', 'office_id')) {
                $table->unsignedBigInteger('office_id')->nullable()->index()->after('sector_id');
            }
            if (! Schema::hasColumn('houses', 'current_unit_id')) {
                $table->unsignedBigInteger('current_unit_id')->nullable()->index()->after('office_id');
            }
            if (! Schema::hasColumn('houses', 'approval_state')) {
                $table->string('approval_state', 20)->default('approved')->index()->after('status');
            }
            if (! Schema::hasColumn('houses', 'created_via')) {
                $table->string('created_via', 10)->default('web')->after('approval_state');
            }
        });

        // Legacy houses were provisioned before the app registration flow.
        // Backfill the mobile fields from the existing phone column so old
        // residents can sign in with their phone number too.
        \Illuminate\Support\Facades\DB::table('houses')
            ->whereNull('mobile_primary')
            ->whereNotNull('phone')
            ->update(['mobile_primary' => \Illuminate\Support\Facades\DB::raw('phone')]);
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn([
                'registration_no',
                'cnic',
                'mobile_primary',
                'mobile_secondary',
                'p_no',
                'rank',
                'unit_name',
                'office_id',
                'current_unit_id',
                'approval_state',
                'created_via',
            ]);
        });
    }
};
