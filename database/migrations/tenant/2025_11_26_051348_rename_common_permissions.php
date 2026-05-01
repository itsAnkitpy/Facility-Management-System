<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     * Renames old permission names to new standardized format
     */
    public function up(): void
    {
        $renames = [
            'users.view' => 'common.view_users',
            'users.create' => 'common.create_users',
            'users.edit' => 'common.edit_users',
            'users.delete' => 'common.delete_users',
            'roles.view' => 'common.view_roles',
            'roles.manage' => 'common.manage_roles',
            'facilities.view' => 'common.view_facilities',
            'facilities.manage' => 'common.manage_facilities',
            'facility_types.manage' => 'common.manage_facility_types',
            'sites.view' => 'common.view_sites',
            'sites.manage' => 'common.manage_sites',
            'vendors.view' => 'common.view_vendors',
            'vendors.manage' => 'common.manage_vendors',
            'dashboard.view' => 'common.view_dashboard',
        ];

        foreach ($renames as $oldName => $newName) {
            DB::table('permissions')
                ->where('name', $oldName)
                ->update(['name' => $newName]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $renames = [
            'common.view_users' => 'users.view',
            'common.create_users' => 'users.create',
            'common.edit_users' => 'users.edit',
            'common.delete_users' => 'users.delete',
            'common.view_roles' => 'roles.view',
            'common.manage_roles' => 'roles.manage',
            'common.view_facilities' => 'facilities.view',
            'common.manage_facilities' => 'facilities.manage',
            'common.manage_facility_types' => 'facility_types.manage',
            'common.view_sites' => 'sites.view',
            'common.manage_sites' => 'sites.manage',
            'common.view_vendors' => 'vendors.view',
            'common.manage_vendors' => 'vendors.manage',
            'common.view_dashboard' => 'dashboard.view',
        ];

        foreach ($renames as $newName => $oldName) {
            DB::table('permissions')
                ->where('name', $newName)
                ->update(['name' => $oldName]);
        }
    }
};

