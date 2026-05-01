<?php

namespace App\Models\Concerns;

use Spatie\Permission\Traits\HasRoles;

/**
 * Tenant-aware wrapper for Spatie HasRoles trait.
 * Only uses role/permission features when in a tenant context.
 */
trait HasTenantRoles
{
    use HasRoles {
        roles as spatieRoles;
        permissions as spatiePermissions;
        hasRole as spatieHasRole;
        hasPermissionTo as spatieHasPermissionTo;
    }

    /**
     * Check if we're in a tenant context
     */
    protected function isTenantContext(): bool
    {
        return app()->bound('currentTenant') && app('currentTenant') !== null;
    }

    /**
     * Override roles relationship to only work in tenant context
     */
    public function roles()
    {
        if (!$this->isTenantContext()) {
            return $this->morphToMany(
                config('permission.models.role'),
                'model',
                config('permission.table_names.model_has_roles'),
                config('permission.column_names.model_morph_key'),
                config('permission.column_names.role_pivot_key')
            )->whereRaw('1 = 0'); // Return empty relation
        }

        return $this->spatieRoles();
    }

    /**
     * Override permissions relationship to only work in tenant context
     */
    public function permissions()
    {
        if (!$this->isTenantContext()) {
            return $this->morphToMany(
                config('permission.models.permission'),
                'model',
                config('permission.table_names.model_has_permissions'),
                config('permission.column_names.model_morph_key'),
                config('permission.column_names.permission_pivot_key')
            )->whereRaw('1 = 0'); // Return empty relation
        }

        return $this->spatiePermissions();
    }

    /**
     * Check if user has role (tenant-aware)
     */
    public function hasRole($roles, string $guard = null): bool
    {
        if (!$this->isTenantContext()) {
            return false;
        }

        return $this->spatieHasRole($roles, $guard);
    }

    /**
     * Check if user has permission (tenant-aware)
     * 
     * OPTIMIZED: Uses request-scoped caching to reduce database queries
     * - First check: Loads permissions from database
     * - Subsequent checks: Uses cached data (same request)
     * - Cache cleared automatically when request ends
     * Safe for multi-tenancy: Each request loads fresh data
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        if (!$this->isTenantContext()) {
            return false;
        }

        try {
            // PERFORMANCE FIX: Load permissions once per request, then reuse
            // Previously: Cleared cache every time (100+ queries per page)
            // Now: Load once, cache within request (1-3 queries per page)
            if (!$this->relationLoaded('permissions') || !$this->relationLoaded('roles')) {
                // Eager load permissions and role permissions in single query
                $this->load('permissions', 'roles.permissions');
            }

            // Check if user has permission via direct lookup
            $guardName = $guardName ?? $this->getDefaultGuardName();
            $allPermissions = $this->getAllPermissions();

            $hasPermission = $allPermissions->contains(function ($perm) use ($permission, $guardName) {
                if (is_string($permission)) {
                    return $perm->name === $permission && $perm->guard_name === $guardName;
                }
                return $perm->id === $permission->id;
            });

            return $hasPermission;
        } catch (\Exception $e) {
            \Log::error('Permission check FAILED', [
                'permission' => $permission,
                'error' => $e->getMessage(),
                'user' => $this->email ?? 'unknown',
            ]);
            return false;
        }
    }

    /**
     * Check if user has any permission (tenant-aware)
     */
    public function hasAnyPermission(...$permissions): bool
    {
        if (!$this->isTenantContext()) {
            return false;
        }

        try {
            return parent::hasAnyPermission(...$permissions);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Check if user has all permissions (tenant-aware)
     */
    public function hasAllPermissions(...$permissions): bool
    {
        if (!$this->isTenantContext()) {
            return false;
        }

        try {
            return parent::hasAllPermissions(...$permissions);
        } catch (\Exception $e) {
            return false;
        }
    }
}

