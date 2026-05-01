<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Creates the registrations table for storing resident/tenant registration requests.
     * Used by the Registration Module (PRD Section 4).
     */
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 15)->unique(); // REG-0001, REG-0002, etc.

            // User Type: 'owner' or 'tenant'
            $table->string('user_type', 20);

            // Personal Information
            $table->string('name');
            $table->string('email');
            $table->string('phone', 50);
            $table->string('unit_number', 50);

            // Equipment/Access Info (nullable - may be assigned later)
            $table->string('fob_number', 100)->nullable();
            $table->string('intercom_code', 100)->nullable();

            // Status Workflow
            $table->string('status', 20)->default('pending'); // pending, approved, rejected, requires_reupload
            $table->text('admin_remarks')->nullable();         // Reason for rejection or notes

            // Reviewed by (admin who approved/rejected)
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            // Site association (which building/site this registration belongs to)
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();

            // Timestamps
            $table->timestamps();

            // Indexes for performance
            $table->index('status');
            $table->index('email');
            $table->index('unit_number');
            $table->index('site_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
