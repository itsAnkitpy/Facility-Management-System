<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('facility_type_id')->constrained('facility_types')->onDelete('restrict');
            $table->foreignId('site_id')->constrained('sites')->onDelete('cascade');
            $table->unsignedInteger('capacity')->nullable(); // Max number of people/units
            $table->enum('pricing_type', ['fixed', 'variable'])->default('fixed');
            $table->decimal('base_price', 10, 2)->nullable(); // For fixed pricing
            $table->decimal('hourly_rate', 10, 2)->nullable(); // For variable pricing
            $table->decimal('deposit_amount', 10, 2)->nullable(); // Security deposit
            $table->json('availability_hours')->nullable(); // Store hours as JSON: {"monday": {"start": "09:00", "end": "22:00"}, ...}
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index('facility_type_id');
            $table->index('site_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};

