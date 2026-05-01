<?php

namespace App\Filament\Concerns;

trait DetectsTenantContext
{
    protected static function isTenantContext(): bool
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return true;
        }

        $request = request();
        if (! $request) {
            return false;
        }

        $host = $request->getHost();
        $baseHost = config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) : null;

        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            return false;
        }

        if ($baseHost && $host === $baseHost) {
            return false;
        }

        if ($baseHost && str_ends_with($host, '.'.$baseHost)) {
            return true;
        }

        $parts = explode('.', $host);
        return count($parts) > 1;
    }
}

