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
            // Refund tracking columns
            $table->string('refund_status')->nullable()->after('status')
                ->comment('pending, approved, rejected, completed');
            $table->decimal('refund_amount', 10, 2)->nullable()->after('refund_status')
                ->comment('Amount to be refunded');
            $table->string('refund_id')->nullable()->after('refund_amount')
                ->comment('Stripe refund ID after processing');
            $table->timestamp('cancelled_at')->nullable()->after('refund_id')
                ->comment('When the booking was cancelled');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at')
                ->comment('Optional reason for cancellation');

            // Index for admin refund queue
            $table->index('refund_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['refund_status']);
            $table->dropColumn([
                'refund_status',
                'refund_amount',
                'refund_id',
                'cancelled_at',
                'cancellation_reason',
            ]);
        });
    }
};
