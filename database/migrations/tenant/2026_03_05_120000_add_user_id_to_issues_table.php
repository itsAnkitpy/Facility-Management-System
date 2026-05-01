<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Add user_id to issues table for dashboard ownership tracking.
     *
     * Nullable because:
     * - Existing kiosk issues were created without user accounts
     * - Kiosk flow may still create issues without a logged-in user
     *
     * Composite index on [user_id, created_at] supports the dashboard
     * "My Requests" list query (ordered by newest first).
     */
    public function up(): void
    {
        \Log::info('[Migration] Adding user_id to issues table');

        Schema::table('issues', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')
                ->nullable()
                ->after('site_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['user_id', 'created_at'], 'issues_user_id_created_at_index');
        });

        \Log::info('[Migration] user_id column added to issues table');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Log::info('[Migration] Dropping user_id from issues table');

        Schema::table('issues', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex('issues_user_id_created_at_index');
            $table->dropColumn('user_id');
        });
    }
};
