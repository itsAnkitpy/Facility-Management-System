<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $baseHost = $this->getBaseHost();

        $this->configurePublicDiskUrl($request);

        if (!$this->shouldAttemptTenantLookup($host, $baseHost)) {
            return $next($request);
        }

        $tenantDomain = $this->extractTenantDomain($host, $baseHost);

        if ($tenantDomain) {
            $tenant = Tenant::where('domain', $tenantDomain)->first();

            if (!$tenant) {
                abort(404, 'Tenant not found');
            }

            if ($tenant->status !== 'active') {
                abort(403, 'Tenant account is suspended');
            }

            // Validate schema exists before making tenant current
            if (!$this->schemaExists($tenant->schema)) {
                Log::error("Tenant schema missing", [
                    'tenant_id' => $tenant->id,
                    'domain' => $tenant->domain,
                    'schema' => $tenant->schema,
                ]);
                abort(500, 'Tenant database is not properly configured');
            }

            $tenant->makeCurrent();
        }

        return $next($request);
    }

    /**
     * Check if tenant schema exists in database
     */
    protected function schemaExists(string $schemaName): bool
    {
        try {
            $result = DB::connection('tenant')->selectOne(
                "SELECT schema_name FROM information_schema.schemata WHERE schema_name = ?",
                [$schemaName]
            );
            return $result !== null;
        } catch (\Exception $e) {
            Log::error("Error checking schema existence", [
                'schema' => $schemaName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    protected function getBaseHost(): ?string
    {
        $appUrl = config('app.url');

        return $appUrl ? parse_url($appUrl, PHP_URL_HOST) : null;
    }

    protected function shouldAttemptTenantLookup(string $host, ?string $baseHost): bool
    {
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            return false;
        }

        if ($baseHost && $host === $baseHost) {
            return false;
        }

        return true;
    }

    protected function extractTenantDomain(string $host, ?string $baseHost): ?string
    {
        if ($baseHost && Str::endsWith($host, '.' . $baseHost)) {
            return Str::before($host, '.' . $baseHost);
        }

        $parts = explode('.', $host);

        return count($parts) > 1 ? $parts[0] : null;
    }

    /**
     * Ensure the public disk URL always matches the current host (avoids CORS issues).
     */
    protected function configurePublicDiskUrl(Request $request): void
    {
        $currentHost = $request->getSchemeAndHttpHost();

        config([
            'filesystems.disks.public.url' => "{$currentHost}/storage",
        ]);
    }
}

