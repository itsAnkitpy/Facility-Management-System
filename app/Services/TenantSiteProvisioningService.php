<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Site;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class TenantSiteProvisioningService
{
    /**
     * Read sites from the selected tenant schema for superadmin management page.
     *
     * Returns plain arrays instead of Eloquent models because Livewire cannot
     * reliably serialize models bound to the non-default 'tenant' connection
     * (the connection is swapped back after the query completes).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listSitesForTenant(Tenant $tenant): array
    {
        try {
            $this->switchToTenantSchema($tenant);

            return Site::on('tenant')
                ->orderBy('name')
                ->get(['id', 'name', 'address', 'site_type', 'timezone', 'status', 'total_units', 'updated_at'])
                ->map(fn (Site $site): array => [
                    'id' => $site->id,
                    'name' => $site->name,
                    'address' => $site->address,
                    'site_type' => $site->site_type,
                    'timezone' => $site->timezone,
                    'status' => $site->status,
                    'total_units' => $site->total_units,
                    'updated_at' => $site->updated_at?->toDateTimeString(),
                ])
                ->toArray();
        } finally {
            $tenant->forgetCurrent();
        }
    }

    /**
     * Create a site inside the selected tenant schema.
     * Context safety is guaranteed via finally -> forgetCurrent().
     */
    public function createSiteForTenant(Tenant $tenant, array $siteData, ?int $actorUserId = null): Site
    {
        try {
            $this->switchToTenantSchema($tenant);

            $site = Site::on('tenant')->create([
                'name' => trim((string) ($siteData['name'] ?? '')),
                'address' => trim((string) ($siteData['address'] ?? '')),
                'site_type' => $siteData['site_type'] ?? 'residential',
                'timezone' => $siteData['timezone'] ?? 'America/Vancouver',
                'status' => $siteData['status'] ?? 'active',
                'total_units' => $siteData['total_units'] ?? null,
                'manager_id' => $siteData['manager_id'] ?? null,
            ]);
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new RuntimeException('Site name already exists for this tenant.', 0, $e);
            }

            throw $e;
        } finally {
            $tenant->forgetCurrent();
        }

        $this->logSiteCreation($tenant, $site, $actorUserId);

        return $site;
    }

    /**
     * Switch DB context to the tenant's schema.
     * Must ALWAYS be paired with forgetCurrent() in a finally block.
     */
    private function switchToTenantSchema(Tenant $tenant): void
    {
        $schemaName = $tenant->schema;

        if (!is_string($schemaName) || $schemaName === '' || !preg_match('/^[a-zA-Z0-9_-]{1,63}$/', $schemaName)) {
            throw new RuntimeException('Invalid tenant schema.');
        }

        $tenant->makeCurrent();
        DB::purge('tenant');
        DB::reconnect('tenant');
        DB::connection('tenant')->statement("SET search_path TO \"{$schemaName}\", public");
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return ($e->errorInfo[0] ?? null) === '23505'
            && str_contains($e->getMessage(), 'sites_name_unique');
    }

    private function logSiteCreation(Tenant $tenant, Site $site, ?int $actorUserId): void
    {
        Log::info('superadmin.site.created', [
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->name,
            'site_id' => $site->id,
            'site_name' => $site->name,
            'actor_user_id' => $actorUserId,
            'ip_address' => request()?->ip(),
        ]);

        // Optional landlord audit row (non-blocking)
        try {
            AuditLog::create([
                'user_id' => $actorUserId,
                'tenant_id' => $tenant->id,
                'action' => 'site.created_by_superadmin',
                'module' => 'common',
                'metadata' => [
                    'site_id' => $site->id,
                    'site_name' => $site->name,
                    'site_timezone' => $site->timezone,
                ],
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to persist audit log for superadmin site creation', [
                'tenant_id' => $tenant->id,
                'site_id' => $site->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
