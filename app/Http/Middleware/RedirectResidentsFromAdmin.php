<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect residents away from Filament admin to user dashboard.
 * 
 * Phase 3: Web App Pivot
 * 
 * Residents are identified by having NO Spatie roles assigned.
 * Staff have Spatie roles (admin, manager, caretaker, etc.)
 */
class RedirectResidentsFromAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip resident check when no tenant context is active.
        // Superadmin operates on the central domain (no subdomain = no tenant).
        // The Spatie roles/permissions tables only exist in tenant schemas,
        // so calling getRoleNames() without a tenant would crash.
        if (!app()->bound('currentTenant') || !app('currentTenant')) {
            return $next($request);
        }

        if (Auth::check()) {
            $user = Auth::user();

            // Block inactive users completely
            if ($user->status === 'inactive') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/admin/login')
                    ->withErrors(['email' => 'Your account has been deactivated.']);
            }

            // No Spatie roles = resident = redirect to user dashboard
            if ($user->getRoleNames()->isEmpty()) {
                return redirect('/dashboard');
            }
        }

        return $next($request);
    }
}
