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
        Schema::table('bookings', function (Blueprint $table) {
            // UUID to group related bookings together (e.g., multi-day booking)
            $table->uuid('booking_group_id')->nullable()->after('public_id');

            // Flag to indicate if this booking is part of a group
            $table->boolean('is_part_of_group')->default(false)->after('booking_group_id');

            // Total amount for the entire group (stored on each booking for convenience)
            $table->decimal('group_total_amount', 10, 2)->nullable()->after('total_amount');

            // Sequence number within the group (Day 1, Day 2, Day 3...)
            $table->integer('day_number')->nullable()->after('is_part_of_group');

            // Index for efficient querying of grouped bookings
            $table->index('booking_group_id', 'idx_booking_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_booking_group');
            $table->dropColumn([
                'booking_group_id',
                'is_part_of_group',
                'group_total_amount',
                'day_number',
            ]);
        });
    }
};
