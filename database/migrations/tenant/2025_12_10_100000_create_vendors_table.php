<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Vendors are external service providers (plumbers, electricians, etc.)
     * who can be assigned to resolve issues.
     */
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();

            // Basic Info
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('company_name')->nullable();

            // Service Category (what kind of work they do)
            $table->string('service_category'); // plumbing, electrical, hvac, etc.

            $table->text('address')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');

            // Site association (optional - vendor can serve all sites if null)
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            // Index for faster lookups
            $table->index(['service_category', 'status']);
        });

        \Log::info('Migration: vendors table created');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
        \Log::info('Migration: vendors table dropped');
    }
};
