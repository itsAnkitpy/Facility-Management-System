<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Multitenancy\Jobs\TenantAware;

class TestTenantAwareJob implements ShouldQueue, TenantAware
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $testMessage = 'Testing tenant awareness'
    ) {
        //
    }

    /**
     * Execute the job.
     * This will verify that the job runs in the correct tenant context.
     */
    public function handle(): void
    {
        // Get current tenant
        $currentTenant = app('currentTenant');
        
        // Test 1: Verify tenant is current
        $tenantId = $currentTenant ? $currentTenant->id : null;
        $tenantName = $currentTenant ? $currentTenant->name : 'No Tenant';
        $tenantSchema = $currentTenant ? $currentTenant->schema : 'No Schema';
        
        // Test 2: Verify cache prefix is tenant-specific
        $cachePrefix = config('cache.prefix');
        
        // Test 3: Verify database connection uses tenant schema
        $searchPath = null;
        try {
            $result = DB::connection('tenant')->selectOne("SHOW search_path");
            $searchPath = $result->search_path ?? 'Unable to get search_path';
        } catch (\Exception $e) {
            $searchPath = 'Error: ' . $e->getMessage();
        }
        
        // Test 4: Try to access tenant's users table
        $userCount = 0;
        try {
            $userCount = DB::connection('tenant')->table('users')->count();
        } catch (\Exception $e) {
            $userCount = -1; // Error indicator
        }
        
        // Test 5: Cache a value with tenant-specific prefix
        $cacheKey = 'test_job_' . time();
        Cache::put($cacheKey, "tenant_{$tenantId}_value", 60);
        $cachedValue = Cache::get($cacheKey);
        
        // Log all test results
        $logData = [
            'job_message' => $this->testMessage,
            'tenant_id' => $tenantId,
            'tenant_name' => $tenantName,
            'tenant_schema' => $tenantSchema,
            'cache_prefix' => $cachePrefix,
            'database_search_path' => $searchPath,
            'user_count' => $userCount,
            'cache_key' => $cacheKey,
            'cached_value' => $cachedValue,
            'timestamp' => now()->toDateTimeString(),
        ];
        
        Log::info('TestTenantAwareJob executed', $logData);
        
        // Also output for immediate verification
        echo "\n=== TestTenantAwareJob Results ===\n";
        echo "Tenant ID: " . ($tenantId ?? 'NULL') . "\n";
        echo "Tenant Name: {$tenantName}\n";
        echo "Tenant Schema: {$tenantSchema}\n";
        echo "Cache Prefix: {$cachePrefix}\n";
        echo "Database Search Path: {$searchPath}\n";
        echo "Users in tenant DB: {$userCount}\n";
        echo "Cache Key: {$cacheKey}\n";
        echo "Cached Value: {$cachedValue}\n";
        echo "===================================\n\n";
    }
}
