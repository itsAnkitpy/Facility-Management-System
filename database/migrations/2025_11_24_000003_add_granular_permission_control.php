<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds support for granular permission control at tenant level.
     * Super Admin can now grant specific permissions instead of entire modules.
     */
    public function up(): void
    {
        // New table: Track which specific permissions each tenant has access to
        Schema::create('tenant_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                  ->constrained('tenants')
                  ->onDelete('cascade');
            $table->foreignId('master_permission_id')
                  ->constrained('master_permissions')
                  ->onDelete('cascade');
            $table->timestamp('granted_at')->nullable();
            $table->timestamps();
            
            // Ensure one record per tenant per permission
            $table->unique(['tenant_id', 'master_permission_id'], 'tenant_permission_unique');
            
            // Indexes for faster queries
            $table->index('tenant_id');
            $table->index('master_permission_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_permissions');
    }
};

