<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Master permissions are created by Super Admin and define all possible
     * permissions in the system. These are templates that get mirrored to
     * tenant schemas when modules are enabled.
     */
    public function up(): void
    {
        Schema::create('master_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50); // reservation, reporting, registration, common
            $table->string('permission', 100)->unique(); // reservation.view_bookings
            $table->text('description')->nullable();
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index('module');
            $table->index(['module', 'permission']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_permissions');
    }
};

