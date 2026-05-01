<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LandingPageController extends Controller
{
    /**
     * Display the landing page based on context (Super Admin or Tenant)
     */
    public function index(Request $request)
    {
        // Detect context
        $context = $this->detectContext($request);

        // Prepare data based on context
        $data = $this->prepareContextData($context);

        // Return appropriate view
        return view("landing.{$context['type']}", $data);
    }

    /**
     * Display the tenant-admin landing page (/staff).
     * 
     * Bouncer logic:
     * 1. No tenant context (central domain) → redirect to /admin/login
     * 2. Already authenticated → redirect based on role
     * 3. Show tenant-admin landing page
     */
    public function staffPortal(Request $request)
    {
        // Use tenant middleware context directly (immune to kiosk cookie)
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        // Q1: Not a tenant domain? Redirect to admin login.
        if (!$tenant) {
            return redirect('/admin/login');
        }

        // Q2: Already logged in? Redirect based on role.
        if (Auth::check()) {
            $user = Auth::user();
            // If user has any roles, they're internal/admin
            if ($user->roles && $user->roles->count() > 0) {
                return redirect('/admin');
            }
            // Otherwise they're a resident
            return redirect('/dashboard');
        }

        // Q3: Show the shared admin/staff landing page
        return view('landing.superadmin', [
            'tenant' => $tenant,
            'staffMode' => true,
        ]);
    }

    /**
     * Detect the current context (Super Admin, Tenant, or Kiosk)
     */
    private function detectContext(Request $request): array
    {
        $host = $request->getHost();
        $baseHost = config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) : null;

        // Check for kiosk cookie (Phase 3 - placeholder for now)
        if ($request->cookie('kiosk_mode')) {
            return [
                'type' => 'kiosk',
                'tenant' => null,
            ];
        }

        // Check for tenant subdomain
        if ($baseHost && $host !== $baseHost && !in_array($host, ['localhost', '127.0.0.1'], true)) {
            if (str_ends_with($host, '.' . $baseHost)) {
                $tenantDomain = \Illuminate\Support\Str::before($host, '.' . $baseHost);

                try {
                    $tenant = Tenant::where('domain', $tenantDomain)->first();

                    if (!$tenant) {
                        abort(404, 'Tenant not found');
                    }

                    if ($tenant->status !== 'active') {
                        abort(403, 'This tenant is currently inactive');
                    }

                    return [
                        'type' => 'tenant',
                        'tenant' => $tenant,
                    ];
                } catch (\Exception $e) {
                    Log::error('Error detecting tenant context', [
                        'host' => $host,
                        'error' => $e->getMessage(),
                    ]);
                    abort(500, 'Error loading tenant information');
                }
            }
        }

        // Default to super admin
        return [
            'type' => 'superadmin',
            'tenant' => null,
        ];
    }

    /**
     * Prepare data for the view based on context
     */
    private function prepareContextData(array $context): array
    {
        $data = [
            'context' => $context['type'],
        ];

        if ($context['type'] === 'tenant' && $context['tenant']) {
            $data['tenant'] = $context['tenant'];

            // Phase 2: Add live stats
            // For now, using static data
            $data['stats'] = [
                'active_reservations' => 24,
                'pending_reports' => 12,
                'new_registrations' => 8,
            ];
        } elseif ($context['type'] === 'superadmin') {
            // Phase 2: Add live stats
            // For now, using static data
            $data['stats'] = [
                'active_tenants' => 12,
                'total_sites' => 45,
                'total_users' => 2300,
            ];
        }

        return $data;
    }
}
