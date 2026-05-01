<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;
use Livewire\Component;

/**
 * Resident Login Component
 *
 * Dedicated login flow for resident/dashboard users.
 * Separates resident authentication from admin/Filament login.
 *
 * Pre-auth intent routing:
 *   - Internal-only user → redirect to /admin/login (no session created)
 *   - Inactive user → block with message
 *   - Resident or dual-role → login and redirect to /dashboard
 */
class ResidentLogin extends Component
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public string $email = '';
    public string $password = '';
    public bool $remember = false;
    public string $errorMessage = '';
    public string $infoMessage = '';
    public bool $isSubmitting = false;

    public $tenant;

    protected $rules = [
        'email' => 'required|email',
        'password' => 'required|min:1',
    ];

    protected $messages = [
        'email.required' => 'Please enter your email address.',
        'email.email' => 'Please enter a valid email address.',
        'password.required' => 'Please enter your password.',
    ];

    public function mount()
    {
        // Resident login only works on tenant subdomains
        if (!app()->bound('currentTenant') || !app('currentTenant')) {
            return redirect('/admin/login');
        }

        $this->tenant = app('currentTenant');

        // Check for flash messages from redirect (e.g. from admin login guardrail)
        if (session('info')) {
            $this->infoMessage = session('info');
        }
    }

    public function login()
    {
        if ($this->isSubmitting) return;
        $this->isSubmitting = true;
        $this->errorMessage = '';
        $this->infoMessage = '';

        $this->validate();
        $throttleKey = $this->throttleKey();

        // Protect resident login from brute-force attempts (parity with admin login policy).
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->errorMessage = "Too many login attempts. Please try again in {$seconds} seconds.";
            $this->isSubmitting = false;
            return;
        }

        try {
            // Step 1: Find user by email (pre-auth check, no session created yet)
            $user = User::where('email', $this->email)->first();

            if (!$user || !Hash::check($this->password, $user->password)) {
                RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
                $this->errorMessage = 'Invalid email or password.';
                $this->isSubmitting = false;
                return;
            }

            // Step 2: Block inactive users
            if ($user->status === 'inactive') {
                RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
                $this->errorMessage = 'Your account has been deactivated. Please contact building management.';
                $this->isSubmitting = false;
                return;
            }

            // Step 3: Pre-auth role check — internal-only users should use admin login
            // "Internal-only" = has internal roles but no resident profile attributes.
            // Use users table fields instead of registrations existence because
            // registrations can be soft-deleted and would misclassify dual-role users.
            $hasRoles = $user->roles()->exists();
            $isResidentProfile = filled($user->user_type) && !is_null($user->site_id);

            if ($hasRoles && !$isResidentProfile) {
                // Internal-only user — do NOT create session, redirect to admin
                RateLimiter::clear($throttleKey);
                $this->isSubmitting = false;
                return redirect('/admin/login')
                    ->with('info', 'Your account is configured for admin access. Please use this login page.');
            }

            // Step 4: Authenticate (resident or dual-role)
            Auth::login($user, $this->remember);

            // Regenerate session to prevent fixation
            request()->session()->regenerate();
            RateLimiter::clear($throttleKey);

            \Log::info('Resident login successful', [
                'user_id' => $user->id,
                'dual_role' => $hasRoles && $isResidentProfile,
            ]);

            return redirect()->intended('/dashboard');

        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred. Please try again.';
            \Log::error('Resident login error', [
                'error' => $e->getMessage(),
                'email' => $this->email,
            ]);
        }

        $this->isSubmitting = false;
    }

    public function render()
    {
        return view('livewire.auth.resident-login')
            ->layout('layouts.user', ['title' => 'Resident Login - ' . $this->tenant?->name]);
    }

    private function throttleKey(): string
    {
        $tenantId = app()->bound('currentTenant') && app('currentTenant')
            ? (string) app('currentTenant')->id
            : 'central';

        return strtolower("resident-login|{$this->email}|{$tenantId}|" . request()->ip());
    }
}
