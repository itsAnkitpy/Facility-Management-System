<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    /**
     * Get the database connection for the model.
     * Always use tenant connection for permissions.
     */
    public function getConnectionName(): ?string
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return 'tenant';
        }

        return config('permission.database_connection', config('database.default'));
    }
}

