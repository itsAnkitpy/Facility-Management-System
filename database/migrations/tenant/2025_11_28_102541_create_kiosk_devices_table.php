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
        Schema::create('kiosk_devices', function (Blueprint $table) {
            $table->id();

            // Site association
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();

            // Device identification
            $table->string('location_label')->nullable()->comment('Human-readable location (e.g., "Near Party Hall")');
            $table->string('device_fingerprint')->comment('Hashed device identification');

            // Registration tracking
            $table->foreignId('registered_by')->constrained('users')->comment('Admin who registered this device');
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamp('expires_at')->comment('Cookie expiration date (1 year from registration)');
            $table->timestamp('last_activity_at')->nullable()->comment('Last time device accessed kiosk');

            // Status management
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes for performance
            $table->index(['site_id', 'is_active']);
            $table->index('expires_at');
            $table->index('last_activity_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kiosk_devices');
    }
};
