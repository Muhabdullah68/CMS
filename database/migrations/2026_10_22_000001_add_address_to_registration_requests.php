<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The app asks the resident for the full address (and confirms the map
     * location) on the property step. That text used to be dropped, which
     * meant the admin office could not see where the unit actually is.
     */
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('registration_requests', 'address')) {
                $table->string('address', 500)->nullable()->after('phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            if (Schema::hasColumn('registration_requests', 'address')) {
                $table->dropColumn('address');
            }
        });
    }
};
