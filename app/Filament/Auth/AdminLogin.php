<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login;

/**
 * Custom Admin Login — Friendly Resident Guardrail
 *
 * Extends Filament's default login to intercept resident-only users
 * with a helpful redirect instead of a generic "invalid credentials" error.
 *
 * Flow:
 *   1. Validate credentials (parent handles rate limiting + form state)
 *   2. If Auth::attempt succeeds, check if user is resident-only
 *   3. Resident-only in tenant context → logout + redirect /resident/login with message
 *   4. Otherwise → continue default Filament flow (canAccessPanel check etc.)
 */
class AdminLogin extends Login
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (\DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();
            return null;
        }

        $data = $this->form->getState();

        if (! Filament::auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        /** @var User $user */
        $user = Filament::auth()->user();

        // F3 Step 3: Friendly guardrail for resident-only users on tenant domain
        $isTenant = app()->bound('currentTenant') && app('currentTenant');

        if ($isTenant && $user->isResident()) {
            // Resident-only — don't leave them with cryptic "access denied"
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();

            $this->redirect('/resident/login');

            session()->flash('info', 'This login is for admin and staff. Please use the Resident Login to access your dashboard.');

            return null;
        }

        // Standard Filament panel access check (superadmin, internal roles)
        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            Filament::auth()->logout();
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
