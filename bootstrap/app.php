<?php

use App\Http\Middleware\IdentifyTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // IdentifyTenant must run BEFORE session/auth middleware
        // because Auth::check() needs the correct tenant database to find users
        $middleware->web(prepend: [
            IdentifyTenant::class,
        ]);

        // Configure auth redirects:
        // - Unauthenticated users -> path-aware login (dashboard routes -> resident login, admin routes -> admin login)
        // - Authenticated users on guest-only pages -> role-aware destination
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            $path = $request->path();
            // Dashboard/user routes -> resident login; everything else -> admin login
            if (str_starts_with($path, 'dashboard') || str_starts_with($path, 'user')) {
                return url('/resident/login');
            }
            return url('/admin/login');
        });
        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request) {
            $user = \Illuminate\Support\Facades\Auth::user();

            if (! $user) {
                return url('/resident/login');
            }

            // Central-domain users (superadmin) and internal-only users should land in admin panel.
            if ($user->is_super_admin || !app()->bound('currentTenant') || !app('currentTenant')) {
                return url('/admin');
            }

            $isResidentProfile = filled($user->user_type) && !is_null($user->site_id);
            $hasRoles = $user->roles()->exists();

            // Internal-only tenant user -> admin panel.
            if ($hasRoles && ! $isResidentProfile) {
                return url('/admin');
            }

            // Resident-only and dual-role users -> resident dashboard.
            return url('/dashboard');
        });

        // Register middleware aliases
        $middleware->alias([
            'kiosk.auth' => \App\Http\Middleware\KioskAuth::class,
            'user.active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'dashboard.access' => \App\Http\Middleware\EnsureDashboardAccess::class,
        ]);

        // Exclude Stripe webhook from CSRF (external calls from Stripe)
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
