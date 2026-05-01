<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Issues are the main records for reported problems.
     * Tracks the full lifecycle: creation → assignment → resolution → closure.
     */
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('public_id')->unique(); // REQ-0001

            // ============================
            // REPORTER INFORMATION
            // ============================
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('unit_number');

            // ============================
            // ISSUE DETAILS
            // ============================
            $table->foreignId('issue_category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['outside', 'inside']); // Denormalized for faster queries
            $table->text('description');
            $table->timestamp('occurred_at')->nullable(); // When the issue occurred

            // ============================
            // STATUS WORKFLOW
            // ============================
            // open → assigned → in_progress → resolved → closed
            // open → assigned → escalated → resolved → closed
            $table->enum('status', [
                'open',        // Just created
                'assigned',    // Assigned to caretaker/vendor
                'in_progress', // Work has started
                'escalated',   // SLA breached and user escalated
                'resolved',    // Issue fixed, awaiting confirmation
                'closed'       // Fully complete
            ])->default('open');

            // ============================
            // ASSIGNMENT
            // ============================
            // Simple approach: store type + ID instead of polymorphic
            $table->enum('assigned_to_type', ['caretaker', 'vendor'])->nullable();
            $table->unsignedBigInteger('assigned_to_id')->nullable();
            $table->timestamp('assigned_at')->nullable();

            // ============================
            // INSIDE UNIT: RESPONSIBILITY
            // ============================
            // Who should pay for the fix?
            $table->enum('responsibility', ['user', 'council'])->nullable();

            // ============================
            // SLA TRACKING
            // ============================
            $table->timestamp('sla_due_at')->nullable();
            $table->boolean('sla_breached')->default(false);
            $table->timestamp('escalated_at')->nullable();

            // ============================
            // RESOLUTION
            // ============================
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();

            // ============================
            // ASSOCIATIONS
            // ============================
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            // ============================
            // INDEXES
            // ============================
            $table->index(['status', 'type']);
            $table->index(['sla_due_at', 'sla_breached']);
            $table->index('public_id');
        });

        \Log::info('Migration: issues table created');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issues');
        \Log::info('Migration: issues table dropped');
    }
};
