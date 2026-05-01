<?php

namespace App\Livewire\Concerns;

use App\Enums\ComponentContext;
use App\Models\Facility;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Makes Kiosk components context-aware.
 *
 * Phase 3: Web App Pivot
 *
 * Context is passed via route defaults ('context' => 'kiosk'|'dashboard')
 * and resolved in mount() using resolveContext(). The result is cached
 * in $this->isDashboard for the entire Livewire lifecycle.
 *
 * IMPORTANT: Never call isDashboardContext() in action methods or render().
 * Livewire AJAX requests go to /livewire/update, so request()->is('dashboard/*') returns false.
 * Always use $this->isDashboard (cached in mount) instead.
 */
trait DetectsBookingContext
{
    /**
     * Resolve and validate the component context from route defaults.
     *
     * Call this in mount() to cache the context for the Livewire lifecycle.
     * Throws on invalid context to surface routing misconfigurations immediately.
     *
     * @throws \InvalidArgumentException if context is not a valid ComponentContext value
     */
    protected function resolveContext(string $context): bool
    {
        $resolved = ComponentContext::tryFrom($context);

        if (!$resolved) {
            throw new \InvalidArgumentException(
                "Invalid component context: '{$context}'. Expected 'kiosk' or 'dashboard'."
            );
        }

        // Persist as public property so it survives Livewire hydration across AJAX cycles
        $this->componentContext = $resolved->value;

        return $resolved === ComponentContext::Dashboard;
    }

    /**
     * Persisted context value, set by resolveContext().
     * Public so Livewire hydrates it across AJAX requests.
     * Locked to prevent client-side tampering.
     * Empty string = non-migrated component (uses request sniffing fallback).
     */
    #[Locked]
    public string $componentContext = '';

    /**
     * Check if we're in dashboard context.
     *
     * Uses persisted $componentContext if resolveContext() was called (migrated components),
     * otherwise falls back to request path check (non-migrated components).
     *
     * @deprecated Use resolveContext() in mount() and $this->isDashboard in actions/render.
     *             This method will be removed after Kiosk\UpdateRegistration cleanup.
     */
    protected function isDashboardContext(): bool
    {
        // If context was resolved via resolveContext(), use persisted value
        if ($this->componentContext !== '') {
            return $this->componentContext === ComponentContext::Dashboard->value;
        }

        // Fallback for non-migrated components (notably Kiosk\UpdateRegistration)
        return Auth::check() && request()->is('dashboard/*');
    }

    /**
     * Check if we're in kiosk (device cookie) context.
     *
     * @deprecated Use !$this->isDashboard instead.
     */
    protected function isKioskContext(): bool
    {
        return request()->is('kiosk/*');
    }

    /**
     * Get the site ID from the appropriate context.
     */
    protected function getContextSiteId(): ?int
    {
        if ($this->isDashboard) {
            $user = Auth::user();
            return $user->site_id;
        }

        // Kiosk context - from middleware
        return request('kiosk_site_id');
    }

    /**
     * F4: Resolve and authorize a facility by ID based on context.
     *
     * Dashboard context: enforces facility.site_id === Auth::user()->site_id
     * and filters to active facilities only.
     * Kiosk context: plain lookup with no site restriction.
     *
     * Returns the Facility model or null. Callers handle the null case.
     *
     * If multi-site users are supported in future, update the dashboard
     * constraint from === to IN (Auth::user()->sites->pluck('id')).
     */
    protected function resolveFacility($facilityId): ?Facility
    {
        if (!$facilityId) {
            return null;
        }

        if ($this->isDashboard) {
            return Facility::where('id', $facilityId)
                ->where('site_id', $this->getContextSiteId())
                ->where('status', 'active')
                ->first();
        }

        // Kiosk context — no site restriction
        return Facility::find($facilityId);
    }

    /**
     * Get the user's email from context.
     */
    protected function getContextEmail(): ?string
    {
        if ($this->isDashboard) {
            return Auth::user()->email;
        }

        // Kiosk context - from session
        return session('booking_email');
    }

    /**
     * Get the appropriate layout for the context.
     */
    protected function getContextLayout(): string
    {
        if ($this->isDashboard) {
            return 'layouts.user';
        }

        return 'layouts.kiosk';
    }

    /**
     * Get route name with correct prefix for context.
     */
    protected function getContextRoute(string $routeName, array $params = []): string
    {
        if ($this->isDashboard) {
            $mapping = [
                // Booking routes
                'kiosk.select-slot' => 'user.book.facility',
                'kiosk.select-slot-single' => 'user.book.facility.single',
                'kiosk.verify-otp' => 'user.book.verify',
                'kiosk.create-booking' => 'user.book.create',
                'kiosk.booking.success' => 'user.book.success',
                'kiosk.track' => 'user.my-bookings',
                'kiosk.booking.cancel' => 'user.booking.cancel',
                'kiosk.home' => 'user.booking',
                // Issue routes
                'kiosk.issue.report' => 'user.issues.report',
                'kiosk.issue.track' => 'user.issues',
                'kiosk.issue.success' => 'user.issues',
            ];

            $dashboardRoute = $mapping[$routeName] ?? $routeName;
            return route($dashboardRoute, $params);
        }

        return route($routeName, $params);
    }

    /**
     * Check if OTP verification should be skipped (user already authenticated).
     */
    protected function shouldSkipOtpVerification(): bool
    {
        return $this->isDashboard;
    }

    /**
     * Get the back URL for the current context.
     */
    protected function getContextBackUrl(): string
    {
        if ($this->isDashboard) {
            return route('user.dashboard');
        }

        return route('kiosk.home');
    }
}
