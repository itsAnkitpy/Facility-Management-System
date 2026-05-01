<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add instruction_email_sent_at column to bookings table.
 *
 * Used as idempotency marker for the 12-hour pre-booking
 * instruction reminder email. Nullable = not yet sent.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('instruction_email_sent_at')->nullable()->after('cancellation_reason');
            $table->index('instruction_email_sent_at', 'idx_bookings_instruction_email');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_instruction_email');
            $table->dropColumn('instruction_email_sent_at');
        });
    }
};
