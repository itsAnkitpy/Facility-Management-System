<?php

namespace App\Livewire\User;

use App\Models\Registration;
use App\Models\RequestTypeConfig;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Intercom / Enterphone Request Form — Resident Dashboard
 *
 * Reads intercom config from request_type_configs, auto-prefills user info,
 * collects display_name and consent_to_disclose,
 * creates a service_request row with submitted_profile snapshot.
 *
 * Security:
 * - Config is resolved server-side from the user's Registration site_id
 * - configId and siteId are #[Locked] to prevent client tampering
 * - Config is re-resolved at submit time to ensure consistency
 *
 * Intercom requests typically have no payment.
 */
class IntercomRequest extends Component
{
    // User info (auto-prefilled, read-only)
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $unitNumber = '';
    public string $userType = '';

    // Intercom-specific fields
    public string $displayName = '';
    public bool $consentToDisclose = false;

    // Config reference — locked to prevent client-side tampering (P1-2 fix)
    #[Locked]
    public ?int $configId = null;
    #[Locked]
    public ?int $siteId = null;
    public bool $paymentRequired = false;

    // State
    public bool $submitted = false;
    public string $submitError = '';
    public ?string $publicId = null;
    public bool $acknowledged = false;

    // Context
    public $tenant;

    public function mount()
    {
        $user = Auth::user();
        $this->tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        // Auto-prefill from registration (also resolves site_id — P1-1 fix)
        $this->autoFillUserDetails($user);

        // Load intercom config for current site
        $this->loadIntercomConfig();

        // Pre-fill display name from user's surname (uppercase)
        $nameParts = explode(' ', $this->name);
        $this->displayName = strtoupper(end($nameParts) ?: '');
    }

    /**
     * Auto-fill user details from their approved registration.
     * Also resolves site_id from Registration (P1-1 fix).
     */
    private function autoFillUserDetails($user): void
    {
        $registration = Registration::where('email', $user->email)
            ->where('status', 'approved')
            ->first();

        if ($registration) {
            $this->name = $registration->name ?? '';
            $this->phone = $registration->phone ?? '';
            $this->unitNumber = $registration->unit_number ?? '';
            $this->userType = $registration->user_type ?? '';
            $this->siteId = $registration->site_id;
        } else {
            $this->name = $user->name ?? '';
        }

        $this->email = $user->email ?? '';
    }

    /**
     * Load Intercom config from request_type_configs, scoped by user's site (P1-1 fix).
     */
    private function loadIntercomConfig(): void
    {
        if (!$this->siteId) {
            return;
        }

        $config = RequestTypeConfig::enabled()
            ->ofType(ServiceRequest::TYPE_INTERCOM)
            ->where('site_id', $this->siteId)
            ->first();

        if (!$config) {
            return;
        }

        $this->configId = $config->id;
        $settings = $config->settings ?? [];
        $this->paymentRequired = $settings['payment_required'] ?? false;
    }

    /**
     * Re-resolve config server-side during submit (P1-2 fix).
     *
     * @return RequestTypeConfig|null
     */
    private function resolveConfigForSubmit(): ?RequestTypeConfig
    {
        if (!$this->siteId) {
            return null;
        }

        return RequestTypeConfig::enabled()
            ->ofType(ServiceRequest::TYPE_INTERCOM)
            ->where('site_id', $this->siteId)
            ->first();
    }

    /**
     * Submit the Intercom request.
     *
     * Security: re-resolves config server-side (P1-2) and uses
     * Registration-derived site_id (P1-1).
     */
    public function submit(): void
    {
        $this->submitError = '';

        // P1-2: Re-resolve config server-side — never trust client-bound configId
        $config = $this->resolveConfigForSubmit();
        if (!$config) {
            $this->submitError = 'Intercom requests are not available for this property.';
            return;
        }

        // Validate acknowledgement
        if (!$this->acknowledged) {
            $this->submitError = 'You must acknowledge the terms before submitting.';
            return;
        }

        // Validate display name
        $this->displayName = trim($this->displayName);
        if (empty($this->displayName)) {
            $this->submitError = 'Please enter a display name for the intercom.';
            return;
        }

        if (strlen($this->displayName) > 30) {
            $this->submitError = 'Display name must be 30 characters or less.';
            return;
        }

        // Validate consent
        if (!$this->consentToDisclose) {
            $this->submitError = 'You must provide consent to disclose your information before submitting.';
            return;
        }

        $user = Auth::user();

        // Build submitted profile snapshot
        $submittedProfile = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'unit_number' => $this->unitNumber,
            'user_type' => $this->userType,
        ];

        // Create the service request with server-resolved config and site
        $serviceRequest = ServiceRequest::create([
            'user_id' => $user->id,
            'site_id' => $this->siteId,    // P1-1: from Registration, not Tenant
            'config_id' => $config->id,     // P1-2: from server-resolved config
            'type' => ServiceRequest::TYPE_INTERCOM,
            'status' => ServiceRequest::STATUS_PENDING,
            'details' => [
                'resident_status' => $this->userType,
                'display_name' => strtoupper($this->displayName),
                'consent_to_disclose' => $this->consentToDisclose,
                'submitted_profile' => $submittedProfile,
            ],
            'payment_amount' => null,  // Intercom typically free
            'payment_status' => null,
        ]);

        $this->publicId = $serviceRequest->public_id;
        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.user.intercom-request')
            ->layout('layouts.user', ['title' => 'Intercom Request - ' . $this->tenant?->name]);
    }
}
