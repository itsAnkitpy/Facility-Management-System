<?php

namespace App\Livewire\User;

use App\Models\Registration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * User-facing Registration Update Component
 *
 * Single-page edit form for authenticated residents to update
 * their registration details. No wizard steps, no OTP, no status change.
 * Sends a change-highlighting email on save.
 */
class UpdateRegistration extends Component
{
    use WithFileUploads;

    // Registration record
    public ?Registration $registration = null;

    // Original values for change tracking
    public array $originalValues = [];

    // Editable fields
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $unitNumber = '';
    public string $intercomCode = '';
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $country = '';
    public string $postalCode = '';
    public string $licensePlate = '';
    public ?bool $hasInsurance = null;
    public array $parkingStalls = [];

    // Read-only display
    public string $buildingName = '';

    // Document uploads (optional replacements)
    public $formK;
    public $insurance;
    public $strataForm;

    // Existing documents info
    public ?string $existingFormK = null;
    public ?string $existingInsurance = null;
    public ?string $existingStrataForm = null;

    // UI state
    public string $successMessage = '';
    public string $errorMessage = '';
    public bool $isRejected = false;
    public ?string $rejectionRemarks = null;

    public function mount()
    {
        $user = Auth::user();

        // Load registration (include soft-deleted for rejected users)
        $this->registration = Registration::withTrashed()
            ->where('user_id', $user->id)
            ->first();

        if (!$this->registration) {
            $this->errorMessage = 'No registration found for your account.';
            return;
        }

        // Check if rejected (soft-deleted)
        if ($this->registration->trashed()) {
            $this->isRejected = true;
            $this->rejectionRemarks = $this->registration->admin_remarks;
            return;
        }

        $this->loadRegistrationData();
        $this->snapshotOriginalValues();
    }

    /**
     * Load all registration data into form fields.
     */
    private function loadRegistrationData(): void
    {
        $reg = $this->registration;

        $this->name = $reg->name ?? '';
        $this->email = $reg->email ?? '';
        $this->phone = $reg->phone ?? '';
        $this->unitNumber = $reg->unit_number ?? '';
        $this->intercomCode = $reg->intercom_code ?? '';
        $this->address = $reg->address ?? '';
        $this->city = $reg->city ?? '';
        $this->province = $reg->province ?? '';
        $this->country = $reg->country ?? '';
        $this->postalCode = $reg->postal_code ?? '';
        $this->licensePlate = $reg->license_plate ?? '';
        $this->hasInsurance = $reg->has_insurance;
        $this->parkingStalls = is_array($reg->parking_stalls) ? $reg->parking_stalls : [];

        // Read-only: building name from site
        $this->buildingName = $reg->site?->name ?? '';

        // Load existing document names
        $this->existingFormK = $reg->getFirstMedia('form_k')?->file_name;
        $this->existingInsurance = $reg->getFirstMedia('insurance')?->file_name;
        $this->existingStrataForm = $reg->getFirstMedia('strata_form')?->file_name;
    }

    /**
     * Snapshot current values for change tracking.
     */
    private function snapshotOriginalValues(): void
    {
        $this->originalValues = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'unit_number' => $this->unitNumber,
            'intercom_code' => $this->intercomCode,
            'address' => $this->address,
            'city' => $this->city,
            'province' => $this->province,
            'country' => $this->country,
            'postal_code' => $this->postalCode,
            'license_plate' => $this->licensePlate,
            'has_insurance' => $this->hasInsurance,
            'parking_stalls' => $this->parkingStalls,
        ];
    }

    /**
     * Compute which fields changed (old → new).
     */
    private function getChanges(): array
    {
        $fieldLabels = [
            'name' => 'Full Name',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'unit_number' => 'Unit Number',
            'intercom_code' => 'Intercom Code',
            'address' => 'Street Address',
            'city' => 'City',
            'province' => 'Province',
            'country' => 'Country',
            'postal_code' => 'Postal Code',
            'license_plate' => 'License Plate',
            'has_insurance' => 'Has Insurance',
            'parking_stalls' => 'Parking Stalls',
        ];

        $currentValues = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'unit_number' => $this->unitNumber,
            'intercom_code' => $this->intercomCode,
            'address' => $this->address,
            'city' => $this->city,
            'province' => $this->province,
            'country' => $this->country,
            'postal_code' => $this->postalCode,
            'license_plate' => $this->licensePlate,
            'has_insurance' => $this->hasInsurance,
            'parking_stalls' => $this->parkingStalls,
        ];

        $changes = [];

        foreach ($currentValues as $key => $newValue) {
            $oldValue = $this->originalValues[$key] ?? null;

            // Handle arrays (parking_stalls)
            if (is_array($newValue) || is_array($oldValue)) {
                $oldArr = is_array($oldValue) ? array_filter($oldValue) : [];
                $newArr = is_array($newValue) ? array_filter($newValue) : [];
                if ($oldArr != $newArr) {
                    $changes[] = [
                        'field' => $fieldLabels[$key] ?? $key,
                        'old' => !empty($oldArr) ? implode(', ', $oldArr) : '(none)',
                        'new' => !empty($newArr) ? implode(', ', $newArr) : '(none)',
                    ];
                }
                continue;
            }

            // Handle booleans
            if (is_bool($newValue) || is_bool($oldValue)) {
                if ($oldValue !== $newValue) {
                    $changes[] = [
                        'field' => $fieldLabels[$key] ?? $key,
                        'old' => $oldValue ? 'Yes' : 'No',
                        'new' => $newValue ? 'Yes' : 'No',
                    ];
                }
                continue;
            }

            // Handle strings
            if ((string) $oldValue !== (string) $newValue) {
                $changes[] = [
                    'field' => $fieldLabels[$key] ?? $key,
                    'old' => $oldValue ?: '(empty)',
                    'new' => $newValue ?: '(empty)',
                ];
            }
        }

        return $changes;
    }

    /**
     * Add a parking stall input.
     */
    public function addParkingStall(): void
    {
        $this->parkingStalls[] = '';
    }

    /**
     * Remove a parking stall input.
     */
    public function removeParkingStall(int $index): void
    {
        unset($this->parkingStalls[$index]);
        $this->parkingStalls = array_values($this->parkingStalls);
    }

    /**
     * Remove a newly uploaded document.
     */
    public function removeDocument(string $type): void
    {
        match ($type) {
            'formK' => $this->formK = null,
            'insurance' => $this->insurance = null,
            'strataForm' => $this->strataForm = null,
            default => null,
        };
    }

    /**
     * Save all changes.
     */
    public function saveChanges()
    {
        $this->validate([
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|min:6|max:50',
            'unitNumber' => 'required|max:50',
            'intercomCode' => 'nullable|max:100',
            'address' => 'nullable|max:255',
            'city' => 'nullable|max:100',
            'province' => 'nullable|max:100',
            'country' => 'nullable|max:100',
            'postalCode' => 'nullable|max:20',
            'licensePlate' => 'nullable|max:50',
            'formK' => 'nullable|file|max:10240',
            'insurance' => 'nullable|file|max:10240',
            'strataForm' => 'nullable|file|max:10240',
        ]);

        try {
            // Track changes before saving
            $changes = $this->getChanges();
            $documentChanges = [];

            // Update registration fields (no status change)
            $this->registration->update([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'unit_number' => $this->unitNumber,
                'intercom_code' => $this->intercomCode ?: null,
                'address' => $this->address ?: null,
                'city' => $this->city ?: null,
                'province' => $this->province ?: null,
                'country' => $this->country ?: null,
                'postal_code' => $this->postalCode ?: null,
                'license_plate' => $this->licensePlate ?: null,
                'has_insurance' => $this->hasInsurance,
                'parking_stalls' => array_filter($this->parkingStalls),
            ]);

            // Also sync name on the user record
            if ($this->registration->user && $this->registration->user->name !== $this->name) {
                $this->registration->user->update(['name' => $this->name]);
            }

            // Replace documents if new ones uploaded
            if ($this->formK) {
                $this->registration->clearMediaCollection('form_k');
                $this->registration->addMedia($this->formK->getRealPath())
                    ->usingFileName($this->formK->getClientOriginalName())
                    ->toMediaCollection('form_k');
                $documentChanges[] = 'Form K';
            }

            if ($this->insurance) {
                $this->registration->clearMediaCollection('insurance');
                $this->registration->addMedia($this->insurance->getRealPath())
                    ->usingFileName($this->insurance->getClientOriginalName())
                    ->toMediaCollection('insurance');
                $documentChanges[] = 'Insurance Certificate';
            }

            if ($this->strataForm) {
                $this->registration->clearMediaCollection('strata_form');
                $this->registration->addMedia($this->strataForm->getRealPath())
                    ->usingFileName($this->strataForm->getClientOriginalName())
                    ->toMediaCollection('strata_form');
                $documentChanges[] = 'Strata Form';
            }

            // Only send email if something actually changed
            if (!empty($changes) || !empty($documentChanges)) {
                Mail::to($this->registration->email)
                    ->send(new \App\Mail\RegistrationUpdatedMail(
                        $this->registration->fresh(),
                        $changes,
                        $documentChanges
                    ));
            }

            \Log::info('Registration updated from dashboard', [
                'public_id' => $this->registration->public_id,
                'changes_count' => count($changes),
                'documents_replaced' => $documentChanges,
            ]);

            // Refresh snapshot and clear file inputs
            $this->loadRegistrationData();
            $this->snapshotOriginalValues();
            $this->formK = null;
            $this->insurance = null;
            $this->strataForm = null;

            session()->flash('success', 'Your registration details have been updated successfully.');
            return redirect()->route('user.dashboard');
        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred while saving. Please try again.';
            \Log::error('Registration update from dashboard failed', [
                'error' => $e->getMessage(),
                'registration_id' => $this->registration->public_id ?? 'unknown',
            ]);
        }
    }

    public function render()
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        return view('livewire.user.update-registration')
            ->layout('layouts.user', ['title' => 'Update Registration - ' . $tenant?->name]);
    }
}
