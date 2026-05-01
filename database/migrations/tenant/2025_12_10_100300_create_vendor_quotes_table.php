<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Vendor quotes track price quotes from vendors for issue resolution.
     * Token-based access allows vendors to submit quotes without logging in.
     */
    public function up(): void
    {
        Schema::create('vendor_quotes', function (Blueprint $table) {
            $table->id();

            // Secure token for external access (no login required)
            $table->string('token', 64)->unique();

            // Relationships
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();

            // Quote Details
            $table->decimal('amount', 10, 2)->nullable(); // Dollar amount
            $table->text('notes')->nullable(); // Vendor's notes/comments

            // Status tracking
            $table->enum('status', [
                'pending',   // Quote request sent, waiting for vendor
                'submitted', // Vendor submitted their quote
                'accepted',  // Admin accepted this quote
                'rejected'   // Admin rejected this quote
            ])->default('pending');

            // Timestamps
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // Quote request expiry
            $table->timestamps();

            // Index for token lookups
            $table->index('token');
            $table->index(['issue_id', 'status']);
        });

        \Log::info('Migration: vendor_quotes table created');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_quotes');
        \Log::info('Migration: vendor_quotes table dropped');
    }
};
