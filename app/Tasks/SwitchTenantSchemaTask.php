<?php

namespace App\Tasks;

use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

class SwitchTenantSchemaTask implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        // Validate and sanitize schema name to prevent SQL injection
        $schemaName = $this->validateSchemaName($tenant->schema);
        
        if (!$schemaName) {
            throw new \RuntimeException("Invalid tenant schema name: {$tenant->schema}");
        }
        
        // Use parameterized query to set search_path
        // PostgreSQL doesn't support parameters for SET, so we validate instead
        DB::connection('tenant')->statement("SET search_path TO \"{$schemaName}\", public");
    }

    /**
     * Validate and sanitize schema name to prevent SQL injection
     * PostgreSQL schema names must be alphanumeric with underscores
     */
    protected function validateSchemaName(?string $schemaName): ?string
    {
        if (empty($schemaName)) {
            return null;
        }

        // Only allow alphanumeric, underscores, and hyphens (common in tenant names)
        // Length limit for safety
        if (!preg_match('/^[a-zA-Z0-9_-]{1,63}$/', $schemaName)) {
            \Log::warning("Invalid schema name detected", ['schema' => $schemaName]);
            return null;
        }

        return $schemaName;
    }

    public function forgetCurrent(): void
    {
        // Reset to default schema
        DB::connection('tenant')->statement("SET search_path TO public");
    }
}

