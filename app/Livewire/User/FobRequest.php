<?php

namespace App\Livewire\User;

use App\Models\Registration;
use App\Models\RequestTypeConfig;
use App\Models\ServiceRequest;
use App\Services\StripeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * FOB Request Form — Resident Dashboard
 *
 * Reads FOB config from request_type_configs, auto-prefills user info,
 * renders dynamic FOB type options with quantities, computes total server-side,
 * creates a service_request row with submitted_profile snapshot.
 *
 * Security:
 * - Config is resolved server-side from the user's Registration site_id
 * - configId and siteId are #[Locked] to prevent client tampering
 * - Config is re-resolved at submit time to ensure consistency
 */
class FobRequest extends Component
{
    // User info (auto-prefilled, read-only)
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $unitNumber = '';
    public string $userType = '';

    // FOB selections: [{fob_type_index: 0, qty: 1}, ...]
    public array $items = [];

    // Computed values
    public float $totalAmount = 0;
    public int $currentFobCount = 0;
    public int $maxPerResident = 4;
    public bool $overLimit = false;

    // Config reference — locked to prevent client-side tampering (P1-2 fix)
    #[Locked]
    public ?int $configId = null;
    #[Locked]
    public ?int $siteId = null;
    public array $fobTypes = [];
    public bool $paymentRequired = true;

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

        // Load FOB config for current site
        $this->loadFobConfig();

        // Get current FOB count for this user
        $this->calculateCurrentFobCount($user);

        // Initialize with one empty item row
        if (!empty($this->fobTypes)) {
            $this->items = [['fob_type_index' => 0, 'qty' => 1]];
            $this->calculateTotal();
        }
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
     * Load FOB config from request_type_configs, scoped by user's site (P1-1 fix).
     */
    private function loadFobConfig(): void
    {
        if (!$this->siteId) {
            return;
        }

        $config = RequestTypeConfig::enabled()
            ->ofType(ServiceRequest::TYPE_FOB)
            ->where('site_id', $this->siteId)
            ->first();

        if (!$config) {
            return;
        }

        $this->configId = $config->id;
        $settings = $config->settings ?? [];
        $this->fobTypes = $settings['fob_types'] ?? [];
        $this->maxPerResident = $settings['max_per_resident'] ?? 4;
        $this->paymentRequired = $settings['payment_required'] ?? true;
    }

    /**
     * Re-resolve config server-side during submit (P1-2 fix).
     * Ignores #[Locked] configId and re-queries fresh to ensure
     * the config is still valid, enabled, and belongs to the correct site/type.
     *
     * @return RequestTypeConfig|null
     */
    private function resolveConfigForSubmit(): ?RequestTypeConfig
    {
        if (!$this->siteId) {
            return null;
        }

        return RequestTypeConfig::enabled()
            ->ofType(ServiceRequest::TYPE_FOB)
            ->where('site_id', $this->siteId)
            ->first();
    }

    /**
     * Get current approved FOB quantity for this user.
     * Uses SUM of details.items[].qty across approved FOB requests.
     */
    private function calculateCurrentFobCount($user): void
    {
        $approvedRequests = ServiceRequest::ownedByUser($user)
            ->ofType(ServiceRequest::TYPE_FOB)
            ->where('status', ServiceRequest::STATUS_APPROVED)
            ->get();

        $count = 0;
        foreach ($approvedRequests as $request) {
            $items = $request->details['items'] ?? [];
            foreach ($items as $item) {
                $count += (int) ($item['qty'] ?? 0);
            }
        }

        $this->currentFobCount = $count;
    }

    /**
     * Add another FOB item row.
     */
    public function addItem(): void
    {
        if (count($this->items) < count($this->fobTypes)) {
            $this->items[] = ['fob_type_index' => 0, 'qty' => 1];
            $this->calculateTotal();
        }
    }

    /**
     * Remove a FOB item row.
     */
    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            array_splice($this->items, $index, 1);
            $this->items = array_values($this->items);
            $this->calculateTotal();
        }
    }

    /**
     * Recalculate total when items or quantities change.
     */
    public function updated($property): void
    {
        if (str_starts_with($property, 'items')) {
            $this->calculateTotal();
        }
    }

    /**
     * Server-side total computation from config pricing × quantities.
     * Never trusts client-side amounts.
     */
    public function calculateTotal(): void
    {
        $this->totalAmount = 0;
        $requestedQty = 0;

        foreach ($this->items as $item) {
            $typeIndex = (int) ($item['fob_type_index'] ?? 0);
            $qty = max(0, (int) ($item['qty'] ?? 0));
            $requestedQty += $qty;

            if (isset($this->fobTypes[$typeIndex])) {
                $price = (float) ($this->fobTypes[$typeIndex]['price'] ?? 0);
                $this->totalAmount += $price * $qty;
            }
        }

        // Check FOB limit
        $this->overLimit = ($this->currentFobCount + $requestedQty) > $this->maxPerResident;
    }

    /**
     * Submit the FOB request.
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
            $this->submitError = 'FOB requests are not available for this property.';
            return;
        }

        // Refresh settings from the authoritative config
        $settings = $config->settings ?? [];
        $fobTypes = $settings['fob_types'] ?? [];
        $paymentRequired = $settings['payment_required'] ?? true;
        $maxPerResident = $settings['max_per_resident'] ?? 4;

        // Validate acknowledgement
        if (!$this->acknowledged) {
            $this->submitError = 'You must acknowledge the Strata Bylaw before submitting.';
            return;
        }

        // Validate at least one item with qty > 0
        $validItems = [];
        foreach ($this->items as $item) {
            $typeIndex = (int) ($item['fob_type_index'] ?? 0);
            $qty = max(0, (int) ($item['qty'] ?? 0));

            if ($qty > 0 && isset($fobTypes[$typeIndex])) {
                $fobType = $fobTypes[$typeIndex];
                $validItems[] = [
                    'fob_type' => $fobType['name'],
                    'qty' => $qty,
                    'unit_price' => (float) $fobType['price'], // snapshot from config
                ];
            }
        }

        if (empty($validItems)) {
            $this->submitError = 'Please select at least one FOB type with a quantity.';
            return;
        }

        // Compute total server-side from config (NEVER from client)
        $serverTotal = 0;
        $requestedQty = 0;
        foreach ($validItems as $vi) {
            $serverTotal += $vi['unit_price'] * $vi['qty'];
            $requestedQty += $vi['qty'];
        }

        // Re-check FOB limit with fresh config values
        if (($this->currentFobCount + $requestedQty) > $maxPerResident) {
            $this->submitError = "This request would exceed the maximum of {$maxPerResident} FOBs per resident.";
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
            'site_id' => $this->siteId,   // P1-1: from Registration, not Tenant
            'config_id' => $config->id,    // P1-2: from server-resolved config
            'type' => ServiceRequest::TYPE_FOB,
            'status' => ServiceRequest::STATUS_PENDING,
            'details' => [
                'resident_status' => $this->userType,
                'items' => $validItems,
                'submitted_profile' => $submittedProfile,
            ],
            'payment_amount' => $paymentRequired && $serverTotal > 0 ? $serverTotal : null,
            'payment_status' => $paymentRequired && $serverTotal > 0 ? ServiceRequest::PAYMENT_PENDING : null,
        ]);

        $this->publicId = $serviceRequest->public_id;

        // Stripe checkout redirect for paid requests
        if ($serviceRequest->requiresPayment()) {
            try {
                $stripeService = app(StripeService::class);
                $checkoutUrl = $stripeService->createServiceRequestCheckout($serviceRequest);

                $this->redirect($checkoutUrl);
                return;
            } catch (\Exception $e) {
                Log::error('Stripe checkout failed for service request', [
                    'service_request_id' => $serviceRequest->id,
                    'public_id' => $serviceRequest->public_id,
                    'error' => $e->getMessage(),
                ]);
                // Request is created but payment failed to initiate.
                // Show success page with payment warning — user can retry from My Requests.
                $this->submitted = true;
                return;
            }
        }

        // No payment required — show success directly
        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.user.fob-request')
            ->layout('layouts.user', ['title' => 'FOB Request - ' . $this->tenant?->name]);
    }
}
