<?php

namespace App\Http\Middleware;

use App\Models\KioskDevice;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class KioskAuth
{
    /**
     * Handle an incoming request.
     *
     * This middleware authenticates kiosk devices using encrypted cookies,
     * validates device registration, and sets the tenant context.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check for kiosk authentication cookie
        $cookieValue = $request->cookie('kiosk_auth');

        if (!$cookieValue) {
            return $this->redirectToRegistration('No kiosk authentication found. Please register this device.');
        }

        try {
            // Decrypt cookie data
            $data = decrypt($cookieValue);

            // Validate required fields
            if (!isset($data['device_id'], $data['site_id'], $data['tenant_id'])) {
                return $this->redirectToRegistration('Invalid device cookie. Please re-register.');
            }

            // Tenant context was already set by IdentifyTenant middleware
            // Just verify the cookie's tenant_id matches current tenant
            $currentTenant = app('currentTenant');

            // If no current tenant, IdentifyTenant middleware didn't run properly
            if (!$currentTenant) {
                Log::warning('KioskAuth: No current tenant found', [
                    'url' => $request->fullUrl(),
                    'host' => $request->getHost(),
                ]);
                return $this->redirectToRegistration('Tenant context not available. Please ensure you are accessing this from a tenant subdomain.');
            }

            // Verify cookie's tenant_id matches the current tenant from subdomain
            if ($currentTenant->id !== $data['tenant_id']) {
                Log::warning('KioskAuth: Tenant mismatch', [
                    'cookie_tenant_id' => $data['tenant_id'],
                    'current_tenant_id' => $currentTenant->id,
                ]);
                return $this->redirectToRegistration('Tenant mismatch. Please re-register this device.');
            }

            // Query kiosk_devices in current tenant schema
            $device = KioskDevice::find($data['device_id']);

            if (!$device) {
                return $this->redirectToRegistration('Device not found. Please re-register.');
            }

            // Verify device is still valid
            if (!$device->isValid()) {
                if ($device->isExpired()) {
                    return $this->redirectToRegistration('Device registration expired. Please re-register.');
                }

                return $this->redirectToRegistration('Device has been deactivated. Contact your administrator.');
            }

            // Verify device matches the stored site
            if ($device->site_id !== $data['site_id']) {
                Log::warning('Kiosk device site mismatch', [
                    'device_id' => $device->id,
                    'cookie_site' => $data['site_id'],
                    'db_site' => $device->site_id,
                ]);

                return $this->redirectToRegistration('Device configuration mismatch. Please re-register.');
            }

            // Update last activity timestamp
            $device->touchActivity();

            // Auto-extend expiry if within 30 days of expiration
            if ($device->expires_at < now()->addDays(30)) {
                $device->extendExpiry();
                Log::info('Kiosk device expiry auto-extended', [
                    'device_id' => $device->id,
                    'new_expiry' => $device->expires_at,
                ]);
            }

            // Store kiosk context in request for easy access in components
            $request->merge([
                'kiosk_device_id' => $device->id,
                'kiosk_site_id' => $device->site_id,
                'kiosk_location' => $device->location_label,
            ]);

            // Share device and site with all views
            view()->share([
                'kioskDevice' => $device,
                'kioskSite' => $device->site,
            ]);

        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            Log::warning('Kiosk cookie decryption failed', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return $this->redirectToRegistration('Invalid device cookie. Please re-register.');
        } catch (\Exception $e) {
            Log::error('Kiosk authentication error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->view('errors.500', [], 500);
        }

        return $next($request);
    }

    /**
     * Redirect to registration page with error message.
     */
    private function redirectToRegistration(string $message): Response
    {
        return redirect()
            ->route('kiosk.register')
            ->withErrors(['registration' => $message]);
    }
}
