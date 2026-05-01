<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F3: Booking Ownership Hardening — Step 1
 *
 * Adds indexes to support dashboard ownership queries before
 * switching from guest_email to user_id-based lookups.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Dashboard "My Bookings" list: WHERE user_id = ? ORDER BY start_datetime DESC
            $table->index(['user_id', 'start_datetime'], 'idx_bookings_user_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_user_start');
        });
    }
};
