<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Fix for phase 2: Drop apartment_number (using unit_number instead) 
     * and make unit_number nullable for new residents.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            // Drop apartment_number - we're using unit_number instead
            if (Schema::hasColumn('registrations', 'apartment_number')) {
                $table->dropColumn('apartment_number');
            }
        });

        // Make unit_number nullable for new residents registering before move-in
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('unit_number', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-add apartment_number if rolled back
        Schema::table('registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('registrations', 'apartment_number')) {
                $table->string('apartment_number', 50)->nullable()->after('address');
            }
        });

        // Note: We don't revert unit_number to NOT NULL as it might break existing data
    }
};
