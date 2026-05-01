<?php

namespace App\Models;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Models\Tenant as BaseTenant;
use Illuminate\Support\Facades\Log;
use App\Models\Permission;
use App\Models\Role;

class Tenant extends BaseTenant
{
    /**
     * Canonical name for the primary admin role (new tenants).
     */
    public const PRIMARY_ADMIN_ROLE = 'Senior Property Manager';

    /**
     * Legacy name for backward compatibility with existing tenants.
     */
    public const LEGACY_ADMIN_ROLE = 'Tenant Admin';

    protected $fillable = [
        'name',
        'domain',
        'schema', // Schema name, e.g., 'tenant_company_a'
        'status',
        'primary_role_name', // Optional custom name for the primary admin role
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Resolve the primary admin role for this tenant's schema.
     *
     * Lookup order:
     *   1. Senior Property Manager (canonical)
     *   2. Tenant Admin (legacy fallback)
     *   3. Create Senior Property Manager if neither exists
     *
     * Must be called while tenant context is active (makeCurrent).
     */
    /**
     * Get the effective primary role name for this tenant.
     *
     * Returns the tenant-specific custom name if one was configured,
     * otherwise falls back to the system-wide constant.
     */
    public function getPrimaryRoleName(): string
    {
        return filled($this->primary_role_name)
            ? $this->primary_role_name
            : self::PRIMARY_ADMIN_ROLE;
    }

    /**
     * Resolve (or create) the primary admin role for this tenant's schema.
     *
     * Lookup order:
     *   1. Tenant's configured role name (from primary_role_name column)
     *   2. Canonical constant 'Senior Property Manager' (for existing tenants)
     *   3. Legacy 'Tenant Admin' (backward compatibility)
     *   4. Create the configured name if none of the above exist
     *
     * Must be called while tenant context is active (makeCurrent).
     */
    public function resolvePrimaryAdminRole(): Role
    {
        $configuredName = $this->getPrimaryRoleName();

        // Try the tenant's configured name first
        $role = Role::where('name', $configuredName)->first();
        if ($role) {
            return $role;
        }

        // For existing tenants whose configured name differs from canonical,
        // also check the canonical constant to avoid orphaning permissions.
        if ($configuredName !== self::PRIMARY_ADMIN_ROLE) {
            $role = Role::where('name', self::PRIMARY_ADMIN_ROLE)->first();
            if ($role) {
                return $role;
            }
        }

        // Legacy fallback
        $role = Role::where('name', self::LEGACY_ADMIN_ROLE)->first();
        if ($role) {
            Log::warning('Using legacy admin role name', [
                'tenant_id' => $this->id,
                'role'      => self::LEGACY_ADMIN_ROLE,
            ]);
            return $role;
        }

        // Nothing found — create the configured name fresh
        return Role::create([
            'name'       => $configuredName,
            'guard_name' => 'web',
        ]);
    }

    /**
     * Create the tenant's schema when tenant is created
     */
    public static function booted(): void
    {
        static::created(function (self $tenant) {
            $tenant->createSchema();
            $tenant->runMigrations();
        });
    }

    public function createSchema(): void
    {
        $schemaName = $this->validateSchemaName($this->schema);

        if (!$schemaName) {
            throw new \RuntimeException("Invalid schema name: {$this->schema}");
        }

        try {
            DB::statement("CREATE SCHEMA IF NOT EXISTS \"{$schemaName}\"");
        } catch (\Exception $e) {
            Log::error("Failed to create tenant schema", [
                'tenant_id' => $this->id,
                'schema' => $schemaName,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException("Failed to create tenant schema: {$e->getMessage()}");
        }
    }

    /**
     * Validate schema name to prevent SQL injection
     */
    protected function validateSchemaName(?string $schemaName): ?string
    {
        if (empty($schemaName)) {
            return null;
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{1,63}$/', $schemaName)) {
            return null;
        }

        return $schemaName;
    }

    public function runMigrations(): void
    {
        try {
            Log::info("Starting tenant migrations", [
                'tenant_id' => $this->id,
                'schema' => $this->schema,
            ]);

            $this->makeCurrent();

            // Verify search_path is correct
            $searchPath = DB::connection('tenant')->selectOne('SHOW search_path');
            Log::info("Current search_path before migrations", [
                'search_path' => $searchPath->search_path ?? 'unknown',
            ]);

            $exitCode = Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);

            $output = Artisan::output();
            Log::info("Migration command completed", [
                'exit_code' => $exitCode,
                'output' => $output,
            ]);

            if ($exitCode !== 0) {
                throw new \RuntimeException("Migration failed with exit code: {$exitCode}");
            }

            // Verify users table was created with status column
            $columns = DB::connection('tenant')->select("
                SELECT column_name 
                FROM information_schema.columns 
                WHERE table_schema = ? AND table_name = 'users'
            ", [$this->schema]);

            Log::info("Users table columns after migration", [
                'schema' => $this->schema,
                'columns' => array_map(fn($col) => $col->column_name, $columns),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to run tenant migrations", [
                'tenant_id' => $this->id,
                'schema' => $this->schema,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Clean up schema if migrations fail
            $this->dropSchema();

            throw new \RuntimeException("Failed to run tenant migrations: {$e->getMessage()}");
        } finally {
            $this->forgetCurrent();
        }
    }

    /**
     * Drop tenant schema (used for cleanup on failure or deletion)
     */
    public function dropSchema(): void
    {
        $schemaName = $this->validateSchemaName($this->schema);

        if (!$schemaName) {
            return;
        }

        try {
            DB::statement("DROP SCHEMA IF EXISTS \"{$schemaName}\" CASCADE");
        } catch (\Exception $e) {
            Log::error("Failed to drop tenant schema", [
                'tenant_id' => $this->id,
                'schema' => $schemaName,
                'error' => $e->getMessage(),
            ]);
            // Don't throw - allow manual cleanup if needed
        }
    }

    /**
     * Enable a module for this tenant.
     * This mirrors all permissions from that module to the tenant's schema.
     */
    public function enableModule(string $module): void
    {
        // Validate module name
        if (!array_key_exists($module, MasterPermission::MODULES)) {
            throw new \InvalidArgumentException("Invalid module: {$module}");
        }

        // Check if already enabled
        if ($this->hasModule($module)) {
            Log::info("Module already enabled", [
                'tenant_id' => $this->id,
                'module' => $module,
            ]);
            return;
        }

        DB::beginTransaction();
        try {
            // 1. Record in tenant_modules table (landlord)
            TenantModule::create([
                'tenant_id' => $this->id,
                'module' => $module,
                'enabled_at' => now(),
            ]);

            // 2. Mirror permissions to tenant schema
            $this->makeCurrent();

            $masterPermissions = MasterPermission::where('module', $module)->get();

            foreach ($masterPermissions as $masterPerm) {
                Permission::firstOrCreate([
                    'name' => $masterPerm->permission,
                    'guard_name' => 'web',
                ]);
            }

            // 3. Auto-grant new module permissions to primary admin role
            $adminRole = $this->resolvePrimaryAdminRole();
            $modulePermissions = Permission::whereIn(
                'name',
                $masterPermissions->pluck('permission')
            )->get();
            $adminRole->givePermissionTo($modulePermissions);

            $this->forgetCurrent();

            DB::commit();

            Log::info("Module enabled for tenant", [
                'tenant_id' => $this->id,
                'module' => $module,
                'permissions_count' => $masterPermissions->count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to enable module", [
                'tenant_id' => $this->id,
                'module' => $module,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Disable a module for this tenant.
     * This removes all permissions from that module in the tenant's schema.
     * 
     * PRODUCTION-READY: Includes database cleanup and audit logging
     */
    public function disableModule(string $module): void
    {
        if (!$this->hasModule($module)) {
            return;
        }

        DB::beginTransaction();
        try {
            // Get permission names before disabling
            $permissionNames = MasterPermission::where('module', $module)
                ->pluck('permission')
                ->toArray();

            // Switch to tenant schema
            $this->makeCurrent();

            // Get permissions to be removed
            $permissions = Permission::whereIn('name', $permissionNames)->get();
            $permissionsCount = $permissions->count();

            // 🔥 PRODUCTION ESSENTIAL 1: Clean up database relationships
            // Prevent orphaned data in pivot tables
            foreach ($permissions as $permission) {
                $permission->roles()->detach();  // Clean role_has_permissions
                $permission->users()->detach();  // Clean model_has_permissions
            }

            // Now safe to delete permissions (no orphaned FK references)
            Permission::whereIn('name', $permissionNames)->delete();

            $this->forgetCurrent();

            // Remove from tenant_modules
            TenantModule::where('tenant_id', $this->id)
                ->where('module', $module)
                ->delete();

            // 🔥 PRODUCTION ESSENTIAL 2: Audit logging
            AuditLog::create([
                'user_id' => auth()->id(),
                'tenant_id' => $this->id,
                'action' => 'module.disabled',
                'module' => $module,
                'metadata' => [
                    'permissions_removed' => $permissionsCount,
                    'tenant_name' => $this->name,
                ],
                'ip_address' => request()->ip(),
            ]);

            DB::commit();

            Log::info("Module disabled for tenant", [
                'tenant_id' => $this->id,
                'module' => $module,
                'permissions_removed' => $permissionsCount,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            $this->forgetCurrent();

            Log::error("Failed to disable module", [
                'tenant_id' => $this->id,
                'module' => $module,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Check if tenant has a module enabled.
     */
    public function hasModule(string $module): bool
    {
        return TenantModule::where('tenant_id', $this->id)
            ->where('module', $module)
            ->exists();
    }

    /**
     * Get all enabled modules for this tenant.
     */
    public function enabledModules()
    {
        return $this->hasMany(TenantModule::class);
    }

    /**
     * Get list of enabled module names.
     */
    public function getEnabledModulesListAttribute(): array
    {
        return $this->enabledModules()->pluck('module')->toArray();
    }

    /**
     * Get the tenant's portal login URL.
     * Builds from subdomain + APP_URL base host.
     *
     * Example: domain=verma, APP_URL=http://fmsystem.test → http://verma.fmsystem.test
     */
    public function getPortalUrlAttribute(): string
    {
        $appUrl = config('app.url'); // e.g. http://fmsystem.test
        $parsed = parse_url($appUrl);

        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? 'localhost';
        $port = isset($parsed['port']) ? ":{$parsed['port']}" : '';

        return "{$scheme}://{$this->domain}.{$host}{$port}/admin/login";
    }
}
