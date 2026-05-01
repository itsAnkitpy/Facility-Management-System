<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds a unique constraint to prevent duplicate facility names within the same site.
     * Different sites can have facilities with the same name, but one site cannot
     * have two facilities with the same name.
     */
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            // Add unique constraint on site_id and name combination
            // This ensures each site can only have one facility with a given name
            $table->unique(['site_id', 'name'], 'facilities_site_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            // Drop the unique constraint
            $table->dropUnique('facilities_site_name_unique');
        });
    }
};
