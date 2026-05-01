<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict /dashboard routes to resident-capable users.
 *
 * Allowed:
 * - resident-only users
 * - dual-role users (internal role + resident profile)
 *
 * Blocked:
 * - staff/internal-only users
 * - central-domain admin context
 */
class EnsureDashboardAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Superadmin and central-domain context should stay in admin panel.
        if ($user->is_super_admin || !app()->bound('currentTenant') || !app('currentTenant')) {
            return redirect('/admin');
        }

        $isResidentProfile = filled($user->user_type) && !is_null($user->site_id);
        $hasRoles = $user->roles()->exists();

        // Internal-only tenant users cannot access resident dashboard.
        if ($hasRoles && !$isResidentProfile) {
            return redirect('/admin')
                ->with('info', 'Your account is configured for admin access. Please use the admin panel.');
        }

        return $next($request);
    }
}

