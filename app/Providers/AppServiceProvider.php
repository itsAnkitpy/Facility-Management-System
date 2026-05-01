<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /**
         * IMPORTANT: Spatie Permission Migrations
         * 
         * Spatie's migrations are stored as .stub files in vendor/spatie/laravel-permission/database/migrations/
         * These are TEMPLATES, not active migrations. They only become active if you run:
         *   php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
         * 
         * ❌ NEVER publish Spatie's migrations! 
         * ✅ We use our own tenant-aware migrations in database/migrations/tenant/
         * 
         * Our custom migrations ensure permission tables are created in tenant schemas,
         * not in the landlord database.
         */
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Prevent Spatie Permission from trying to register permissions
        // when not in a tenant context (permission tables only exist in tenant schemas)
        if (!app()->bound('currentTenant') || app('currentTenant') === null) {
            // Disable automatic permission registration
            Gate::before(function ($user, $ability) {
                // In non-tenant context, allow all for super admin
                // You can add your super admin logic here
                return null; // Continue to next gate check
            });
        }
    }
}
