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
        Schema::table('registrations', function (Blueprint $table) {
            // Registration category: existing (onboarding) or new (move-in)
            $table->string('registration_category')->default('existing')->after('site_id');

            // Address fields (for new residents) - use existing unit_number for apartment
            $table->string('street_number', 50)->nullable()->after('registration_category');
            $table->string('address', 255)->nullable()->after('street_number');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('province', 100)->nullable()->after('city');
            $table->string('country', 100)->default('Canada')->after('province');
            $table->string('postal_code', 20)->nullable()->after('country');

            // Move-in fields (for new residents)
            $table->date('move_in_date')->nullable()->after('postal_code');
            $table->json('parking_stalls')->nullable()->after('move_in_date');  // JSON array
            $table->string('license_plate', 50)->nullable()->after('parking_stalls');

            // Access items checklist (for new residents)
            $table->json('access_items')->nullable()->after('license_plate');  // ['intercom', 'fob', etc.]

            // Index for filtering
            $table->index('registration_category');
        });

        // Make unit_number nullable for new residents registering before move-in
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('unit_number', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['registration_category']);

            $table->dropColumn([
                'registration_category',
                'street_number',
                'address',
                'city',
                'province',
                'country',
                'postal_code',
                'move_in_date',
                'parking_stalls',
                'license_plate',
                'access_items',
            ]);
        });

        // Revert unit_number to NOT NULL (may fail if data exists with nulls)
        // Schema::table('registrations', function (Blueprint $table) {
        //     $table->string('unit_number', 50)->nullable(false)->change();
        // });
    }
};
