<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Phase 3: Web App Pivot
     * - Adds phone, user_type, site_id columns for resident support
     * 
     * Note: Role management uses Spatie Permission (model_has_roles table).
     * Residents = users with NO Spatie roles assigned.
     * Staff = users with Spatie roles (admin, manager, caretaker).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Contact phone number
            $table->string('phone', 50)->nullable()->after('email');

            // User type: 'owner' or 'tenant' for residents, null for staff
            $table->string('user_type')->nullable()->after('phone');

            // Site association (which building the user belongs to)
            $table->foreignId('site_id')->nullable()->after('user_type')
                ->constrained('sites')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropColumn(['phone', 'user_type', 'site_id']);
        });
    }
};
