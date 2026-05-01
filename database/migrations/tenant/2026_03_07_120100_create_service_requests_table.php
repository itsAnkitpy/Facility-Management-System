<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Create the service_requests table.
     *
     * Stores resident-submitted service requests (FOB, intercom, move-in/out).
     * Each row is an instance linked to a request_type_config.
     * Details JSON holds the type-specific form data + submit-time snapshot.
     */
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 15)->unique(); // SR-0001, SR-0002, ...

            // Ownership
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('config_id')->constrained('request_type_configs')->cascadeOnDelete();

            // Type (denormalized from config — MUST match config.type, enforced in model boot)
            $table->string('type', 30);
            // Status: pending, approved, rejected
            $table->string('status', 20)->default('pending');

            // Type-specific form data + submitted_profile snapshot
            $table->json('details')->nullable();

            // Admin review
            $table->text('admin_remarks')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            // Payment (nullable — not all types require payment)
            $table->decimal('payment_amount', 10, 2)->nullable();
            $table->string('payment_status', 20)->nullable(); // pending, paid, refunded
            $table->string('stripe_session_id')->nullable();
            $table->string('stripe_payment_intent_id')->nullable();

            $table->timestamps();

            // Composite indexes for common query patterns
            $table->index(['user_id', 'type', 'status']); // My Requests list + FOB count
            $table->index(['site_id', 'type', 'status']);  // Admin filtered views
            $table->index('created_at');                    // Ordering
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
