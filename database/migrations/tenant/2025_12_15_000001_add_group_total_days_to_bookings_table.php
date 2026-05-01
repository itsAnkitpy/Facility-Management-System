<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Adds group_total_days to store the number of days in a multi-day booking group.
     * This eliminates N+1 queries when displaying booking lists in the admin panel.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->integer('group_total_days')
                ->nullable()
                ->after('group_total_amount')
                ->comment('Total number of days in the booking group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('group_total_days');
        });
    }
};
