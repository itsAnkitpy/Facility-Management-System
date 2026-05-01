<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensure user has active status to access protected modules.
 * 
 * Phase 3: Web App Pivot
 * 
 * Pending, rejected, and requires_reupload users can login and view their 
 * dashboard, but cannot access booking/issues modules until approved.
 */
class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->status !== 'active') {
                return redirect()->route('user.dashboard')
                    ->with('error', 'Your account must be approved to access this feature.');
            }
        }

        return $next($request);
    }
}
