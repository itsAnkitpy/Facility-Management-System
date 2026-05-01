<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add primary_role_name to tenants table (landlord schema).
     *
     * Allows Super Admins to customise the designation given to the first
     * admin user created for each new tenant.
     *
     * NULL = use the default ("Senior Property Manager").
     * All existing tenants remain unaffected.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('primary_role_name', 100)
                ->nullable()
                ->after('status')
                ->comment('Custom name for the primary admin role. NULL = use default (Senior Property Manager).');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('primary_role_name');
        });
    }
};
