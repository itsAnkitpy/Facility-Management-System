<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Create the request_type_configs table.
     *
     * Stores admin-configurable settings per request type per site.
     * Follows the Facilities pattern: admin defines rules, residents submit instances.
     */
    public function up(): void
    {
        Schema::create('request_type_configs', function (Blueprint $table) {
            $table->id();

            // Site association
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();

            // Request type (fob, intercom, move_in, move_out)
            $table->string('type', 30);

            // Whether this request type is available for residents
            $table->boolean('is_enabled')->default(true);

            // Tenant-specific settings (pricing, limits, custom field config)
            // Example FOB: {"max_per_resident": 4, "fob_types": [{"name": "Round FOB", "price": 40}]}
            $table->json('settings')->nullable();

            $table->timestamps();

            // One config per type per site
            $table->unique(['site_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_type_configs');
    }
};
