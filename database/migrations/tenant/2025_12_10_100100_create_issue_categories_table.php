<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Issue categories define types of issues with their SLA and priority.
     * Examples: "Elevator Disruption", "Water Leak", "Noise Complaint"
     */
    public function up(): void
    {
        Schema::create('issue_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // "Elevator Disruption", "Water Leak"

            // Type: outside (common areas) or inside (private unit)
            $table->enum('type', ['outside', 'inside']);

            // Priority determines urgency
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');

            // SLA: hours within which issue should be resolved
            $table->integer('sla_hours')->default(24);

            $table->boolean('is_active')->default(true);

            // Site association (optional - category can apply to all sites if null)
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            // Index for filtering
            $table->index(['type', 'is_active']);
        });

        \Log::info('Migration: issue_categories table created');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issue_categories');
        \Log::info('Migration: issue_categories table dropped');
    }
};
