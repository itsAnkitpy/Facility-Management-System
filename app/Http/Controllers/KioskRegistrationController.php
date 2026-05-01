<?php

namespace App\Http\Controllers;

use App\Models\KioskDevice;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class KioskRegistrationController extends Controller
{
    /**
     * Show the kiosk device registration form.
     */
    public function showRegistrationForm()
    {
        // Require authentication - abort if not logged in
        if (!Auth::check()) {
            abort(403, 'You must be logged in as an administrator to register kiosk devices.');
        }

        $sites = $this->getUserSites();

        return view('kiosk.register', ['sites' => $sites]);
    }

    /**
     * Register a new kiosk device.
     */
    public function register(Request $request)
    {
        if (!Auth::check()) {
            abort(403, 'Authentication required.');
        }

        // Validate request (without DB check for site_id yet)
        $validated = $request->validate([
            'site_id' => 'required|integer',
            'location_label' => 'nullable|string|max:100',
        ]);

        // Manually verify site exists (using tenant-aware Site model)
        $site = Site::find($validated['site_id']);

        if (!$site) {
            return back()->withErrors([
                'site_id' => 'The selected site is invalid.'
            ])->withInput();
        }


        // Generate device fingerprint
        $fingerprint = $this->generateDeviceFingerprint($request);

        // Tenant context is already set by IdentifyTenant middleware
        // No need to call makeCurrent() - we're already in the correct tenant schema

        // Get current tenant for storing in cookie
        $currentTenant = app('currentTenant');

        if (!$currentTenant) {
            return back()->withErrors([
                'general' => 'Unable to determine tenant context. Please try again.'
            ])->withInput();
        }

        // Create kiosk device record in current tenant schema
        $device = KioskDevice::create([
            'site_id' => $site->id,
            'location_label' => $validated['location_label'] ?? null,
            'device_fingerprint' => $fingerprint,
            'registered_by' => Auth::id(),
            'registered_at' => now(),
            'expires_at' => now()->addYear(),
            'is_active' => true,
        ]);

        // Create encrypted cookie data
        $cookieData = [
            'device_id' => $device->id,
            'site_id' => $device->site_id,
            'tenant_id' => $currentTenant->id,
            'fingerprint' => $device->device_fingerprint,
        ];



        $encryptedValue = encrypt($cookieData);

        // Create cookie with proper settings for local development
        // secure: false (allow HTTP), httpOnly: true (prevent JavaScript access)
        return redirect()
            ->route('kiosk.register.success')
            ->cookie(
                'kiosk_auth',           // name
                $encryptedValue,        // value
                525600,                 // minutes (1 year)
                '/',                    // path
                null,                   // domain (current domain)
                false,                  // secure (false = allow HTTP)
                true                    // httpOnly (true = prevent JS access)
            );
    }

    /**
     * Show registration success page (allows cookie to be set before accessing kiosk).
     */
    public function success()
    {
        // This route doesn't require kiosk.auth middleware
        // It just shows success and provides a link to kiosk home
        return view('kiosk.register-success');
    }

    /**
     * Generate device fingerprint.
     */
    private function generateDeviceFingerprint(Request $request): string
    {
        $existingUuid = $request->cookie('kiosk_device_uuid');

        $components = [
            $existingUuid ?? Str::uuid()->toString(),
            $request->userAgent(),
            $request->header('Accept-Language'),
            config('app.key'),
        ];

        return hash('sha256', implode('|', $components));
    }

    /**
     * Get sites accessible to current user.
     */
    private function getUserSites()
    {
        $user = Auth::user();

        // Sites are tenant-scoped by schema, not by tenant_id column
        // When in tenant context, user can see all sites in that tenant
        // When not in tenant context (landlord/super admin), show all sites

        if ($user->is_super_admin ?? false) {
            // Super admin: show all sites across all tenants
            // This requires switching contexts, so for now just show message
            return collect(); // Empty for now, super admin should use Filament
        }

        // Regular users: return all sites (already filtered by tenant schema)
        return Site::all();
    }
}
