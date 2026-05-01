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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique(); // BK-0001, BK-0002, etc.

            // Relationships
            $table->foreignId('facility_id')->constrained('facilities')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Guest information (for kiosk users without accounts)
            $table->string('guest_name');
            $table->string('guest_email');
            $table->string('guest_phone');
            $table->string('guest_unit_number')->nullable();

            // Booking dates (stored in UTC)
            $table->timestamp('start_datetime');
            $table->timestamp('end_datetime');

            // Status management
            $table->enum('status', [
                'pending',
                'confirmed',
                'cancelled',
                'completed',
                'payment_failed',
                'expired'
            ])->default('pending');

            // Pricing
            $table->enum('pricing_type', ['fixed', 'variable']);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('deposit_amount', 10, 2)->nullable();

            // Stripe integration
            $table->string('payment_intent_id')->nullable();
            $table->string('stripe_payment_status')->nullable();
            $table->string('stripe_event_id')->nullable()->unique(); // For idempotency

            // Additional info
            $table->text('extras_notes')->nullable();
            $table->timestamps();

            // Indexes for performance and concurrency control
            $table->index(['facility_id', 'start_datetime']);
            $table->index('status');
            $table->index('guest_email');
            $table->index('public_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
