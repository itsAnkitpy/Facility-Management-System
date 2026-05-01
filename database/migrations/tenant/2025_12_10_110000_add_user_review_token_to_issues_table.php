<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        \Log::info('[Migration] Adding user_review_token to issues table');

        Schema::table('issues', function (Blueprint $table) {
            $table->string('user_review_token', 64)->nullable()->unique()->after('resolved_by');
        });

        \Log::info('[Migration] user_review_token column added successfully');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Log::info('[Migration] Dropping user_review_token from issues table');

        Schema::table('issues', function (Blueprint $table) {
            $table->dropColumn('user_review_token');
        });
    }
};
