<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tracks which modules are enabled for each tenant.
     * When a module is enabled, its permissions are mirrored to the tenant schema.
     */
    public function up(): void
    {
        Schema::create('tenant_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                  ->constrained('tenants')
                  ->onDelete('cascade');
            $table->string('module', 50); // reservation, reporting, registration
            $table->timestamp('enabled_at')->nullable();
            $table->timestamps();
            
            // Ensure one record per tenant per module
            $table->unique(['tenant_id', 'module']);
            
            // Indexes
            $table->index('tenant_id');
            $table->index('module');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_modules');
    }
};

