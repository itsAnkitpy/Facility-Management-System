<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $duplicates = DB::table('sites')
            ->select('name', DB::raw('COUNT(*) as total'))
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name')
            ->toArray();

        if (!empty($duplicates)) {
            throw new \RuntimeException(
                'Cannot add unique index on sites.name: duplicate names exist in this tenant schema. ' .
                'Resolve duplicates first: ' . implode(', ', $duplicates)
            );
        }

        Schema::table('sites', function (Blueprint $table) {
            $table->unique('name', 'sites_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique('sites_name_unique');
        });
    }
};
