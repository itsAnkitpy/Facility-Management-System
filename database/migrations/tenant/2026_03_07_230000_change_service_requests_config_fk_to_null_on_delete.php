<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * P1-3 Fix: Prevent config deletion from cascading to historical requests.
 *
 * Changes:
 * - Make config_id nullable on service_requests
 * - Change FK from cascadeOnDelete → nullOnDelete
 *
 * This ensures deleting/disabling a config does NOT wipe request history.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            // Drop existing FK constraint
            $table->dropForeign(['config_id']);

            // Make column nullable
            $table->foreignId('config_id')
                ->nullable()
                ->change();
        });

        Schema::table('service_requests', function (Blueprint $table) {
            // Re-add FK with nullOnDelete instead of cascadeOnDelete
            $table->foreign('config_id')
                ->references('id')
                ->on('request_type_configs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropForeign(['config_id']);
        });

        // Set any nulls back to avoid constraint violation
        DB::table('service_requests')
            ->whereNull('config_id')
            ->delete();

        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreignId('config_id')
                ->change();

            $table->foreign('config_id')
                ->references('id')
                ->on('request_type_configs')
                ->cascadeOnDelete();
        });
    }
};
