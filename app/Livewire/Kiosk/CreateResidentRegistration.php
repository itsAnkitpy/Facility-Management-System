<?php

namespace App\Livewire\Kiosk;

use App\Models\Registration;
use App\Models\Site;
use App\Services\OtpService;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateResidentRegistration extends Component
{
    use WithFileUploads;

    // Multi-step wizard
    // Dynamic steps based on registration category
    public $step = 1;

    // Step constants for EXISTING residents (6 steps - same as before)
    public const EXISTING_STEP_TYPE = 1;        // Owner/Tenant
    public const EXISTING_STEP_INFO = 2;        // Name, Email, Phone, Unit
    public const EXISTING_STEP_OTP = 3;         // Email verification
    public const EXISTING_STEP_ACCESS = 4;      // Fob, Intercom (optional)
    public const EXISTING_STEP_DOCUMENTS = 5;   // Form K, Insurance, Strata (optional)
    public const EXISTING_STEP_REVIEW = 6;      // Review & Submit

    // Step constants for NEW residents (8 steps)
    public const NEW_STEP_TYPE = 1;             // Owner/Tenant
    public const NEW_STEP_INFO = 2;             // Name, Email, Phone
    public const NEW_STEP_OTP = 3;              // Email verification
    public const NEW_STEP_ADDRESS = 4;          // Full address
    public const NEW_STEP_BUILDING = 5;         // Site, Move-in, Parking
    public const NEW_STEP_DOCUMENTS = 6;        // All documents + access items
    public const NEW_STEP_REVIEW = 7;           // Review & Submit

    // Registration category (NEW: first selection)
    public string $registrationCategory = '';  // 'existing' or 'new'

    // Form data - Basic (both types)
    public $userType = '';  // owner or tenant
    public $name = '';
    public $email = '';
    public $phone = '';
    public $unitNumber = '';  // Required for existing, optional for new
    public $fobNumber = '';
    public $intercomCode = '';

    // Form data - Address (new residents only)
    public string $streetNumber = '';
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $country = 'Canada';
    public string $postalCode = '';

    // Form data - Building & Move-in (new residents only)
    public ?string $selectedSiteId = null;
    public ?string $moveInDate = null;
    public array $parkingStalls = [];
    public string $licensePlate = '';

    // Access items selection (new residents)
    public array $accessItems = [];  // ['intercom', 'fob', 'mailbox', 'keys']

    // Document uploads (optional for both)
    public $formK;
    public $insurance;
    public $strataForm;

    // Access item uploads (new residents)
    public $accessIntercom;
    public $accessFob;
    public $accessMailbox;
    public $accessKeys;

    // OTP verification
    public $otpCode = '';
    public $otpSent = false;
    public $emailVerified = false;

    // SMS OTP support
    public string $otpChannel = 'email';  // 'email' or 'sms'
    public bool $showEmailFallback = false;
    public string $smsError = '';

    // Context
    public $siteId;
    public $siteName;
    public $sites = [];  // For new resident site dropdown

    // Error handling
    public $errorMessage = '';

    // Province options
    public array $provinces = [
        'AB' => 'Alberta',
        'BC' => 'British Columbia',
        'MB' => 'Manitoba',
        'NB' => 'New Brunswick',
        'NL' => 'Newfoundland and Labrador',
        'NS' => 'Nova Scotia',
        'NT' => 'Northwest Territories',
        'NU' => 'Nunavut',
        'ON' => 'Ontario',
        'PE' => 'Prince Edward Island',
        'QC' => 'Quebec',
        'SK' => 'Saskatchewan',
        'YT' => 'Yukon',
    ];

    protected $messages = [
        'userType.required' => 'Please select if you are an Owner or Tenant.',
        'name.required' => 'Please enter your full name.',
        'email.required' => 'Please enter your email address.',
        'email.email' => 'Please enter a valid email address.',
        'phone.required' => 'Please enter your phone number.',
        'unitNumber.required' => 'Please enter your unit number.',
        'otpCode.required' => 'Please enter the verification code.',
        'otpCode.digits' => 'The verification code must be 6 digits.',
        'streetNumber.required' => 'Please enter the street number.',
        'address.required' => 'Please enter the street address.',
        'city.required' => 'Please enter the city.',
        'province.required' => 'Please select the province.',
        'postalCode.required' => 'Please enter the postal code.',
        'selectedSiteId.required' => 'Please select a building.',
        'moveInDate.required' => 'Please select your move-in date.',
    ];

    public function mount()
    {
        // Get site from kiosk context (for existing residents)
        $this->siteId = request('kiosk_site_id');
        $site = Site::find($this->siteId);
        $this->siteName = $site?->name ?? 'Unknown Site';

        // Load all sites for new resident dropdown
        $this->sites = Site::orderBy('name')->get();
    }

    // ==========================================
    // CATEGORY SELECTION
    // ==========================================

    public function selectCategory($category)
    {
        $this->registrationCategory = $category;
        $this->step = 1;  // Start at Step 1 (Type selection)
    }

    public function isNewResident(): bool
    {
        return $this->registrationCategory === 'new';
    }

    public function isExistingResident(): bool
    {
        return $this->registrationCategory === 'existing';
    }

    // ==========================================
    // STEP 1: SELECT USER TYPE (BOTH)
    // ==========================================

    public function selectType($type)
    {
        $this->userType = $type;
        $this->step = 2;  // Go to personal info
    }

    // ==========================================
    // STEP 2: PERSONAL INFO (BOTH)
    // ==========================================

    public function submitInfo()
    {
        $rules = [
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|min:6|max:50',
        ];

        // Existing residents need unit number here
        if ($this->isExistingResident()) {
            $rules['unitNumber'] = 'required|max:50';
        }

        $this->validate($rules);
        $this->errorMessage = '';
        $this->step = 3;  // Go to OTP
        // Don't auto-send OTP - let user choose channel first in Step 3
    }

    // ==========================================
    // STEP 3: OTP VERIFICATION (BOTH)
    // ==========================================

    public function sendOtp()
    {
        try {
            $otpService = app(OtpService::class);

            if ($this->otpChannel === 'sms') {
                \Log::info('Registration OTP: Attempting SMS', [
                    'phone' => substr($this->phone, 0, -4) . '****',
                    'type' => OtpService::TYPE_REGISTRATION,
                ]);

                $code = $otpService->generate(
                    $this->phone,
                    OtpService::TYPE_REGISTRATION,
                    OtpService::CHANNEL_SMS
                );

                \Log::info('Registration OTP: SMS sent successfully');
            } else {
                \Log::info('Registration OTP: Attempting email', [
                    'email' => $this->email,
                    'type' => OtpService::TYPE_REGISTRATION,
                ]);

                $code = $otpService->generate(
                    $this->email,
                    OtpService::TYPE_REGISTRATION,
                    OtpService::CHANNEL_EMAIL
                );

                \Log::info('Registration OTP: Email sent successfully');
            }

            $this->otpSent = true;
            $this->smsError = '';
            $this->showEmailFallback = false;
            $this->errorMessage = '';
        } catch (\Exception $e) {
            \Log::error('Registration OTP: Failed to send', [
                'channel' => $this->otpChannel,
                'error' => $e->getMessage(),
            ]);

            if ($this->otpChannel === 'sms') {
                $this->smsError = $e->getMessage();
                $this->showEmailFallback = true;
            } else {
                $this->errorMessage = $e->getMessage();
            }
        }
    }

    public function resendOtp()
    {
        try {
            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->phone : $this->email;
            $otpService->resend($recipient, OtpService::TYPE_REGISTRATION, $this->otpChannel);
            $this->errorMessage = '';

            $destination = $this->otpChannel === 'sms' ? 'phone' : 'email';
            session()->flash('otpResent', "Verification code resent to your {$destination}.");
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function verifyOtp()
    {
        $this->validate([
            'otpCode' => 'required|digits:6',
        ]);

        try {
            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->phone : $this->email;
            $otpService->verify($recipient, $this->otpCode, $this->otpChannel);
            $this->emailVerified = true;
            $this->errorMessage = '';

            // Next step depends on category
            if ($this->isNewResident()) {
                $this->step = 4;  // Go to Address
            } else {
                $this->step = 4;  // Go to Access Info
            }
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * Switch from SMS to Email channel (fallback)
     */
    public function switchToEmail()
    {
        $this->otpChannel = 'email';
        $this->otpSent = false;
        $this->otpCode = '';
        $this->showEmailFallback = false;
        $this->smsError = '';
        $this->errorMessage = '';
    }

    // Step 4: Submit Access Info (optional)
    public function submitAccessInfo()
    {
        $this->validate([
            'fobNumber' => 'nullable|max:100',
            'intercomCode' => 'nullable|max:100',
        ]);

        $this->step = 5;  // Go to Documents
    }

    public function skipAccessInfo()
    {
        $this->step = 5;  // Go to Documents
    }

    // ==========================================
    // STEP 4 (NEW): ADDRESS
    // ==========================================

    public function submitAddress()
    {
        $this->validate([
            'streetNumber' => 'required|max:50',
            'address' => 'required|max:255',
            'unitNumber' => 'required|max:50',  // Unit/Apt they're moving into
            'city' => 'required|max:100',
            'province' => 'required|max:100',
            'postalCode' => 'required|max:20',
        ]);

        $this->errorMessage = '';
        $this->step = 5;  // Go to Building & Move-in
    }

    // ==========================================
    // STEP 5 (NEW): BUILDING & MOVE-IN
    // ==========================================

    public function submitBuilding()
    {
        $this->validate([
            'selectedSiteId' => 'required|exists:tenant.sites,id',
            'moveInDate' => 'required|date|after_or_equal:today',
            'parkingStalls' => 'nullable|array',
            'licensePlate' => 'nullable|max:50',
        ]);

        $this->errorMessage = '';
        $this->step = 6;  // Go to Documents & Access Items
    }

    public function addParkingStall()
    {
        $this->parkingStalls[] = '';
    }

    public function removeParkingStall($index)
    {
        unset($this->parkingStalls[$index]);
        $this->parkingStalls = array_values($this->parkingStalls);
    }

    public function toggleAccessItem($item)
    {
        if (in_array($item, $this->accessItems)) {
            $this->accessItems = array_values(array_diff($this->accessItems, [$item]));
        } else {
            $this->accessItems[] = $item;
        }
    }

    // ==========================================
    // STEP 5 (EXISTING) / STEP 6 (NEW): DOCUMENTS
    // ==========================================

    public function submitDocuments()
    {
        // Move to Review step
        if ($this->isNewResident()) {
            $this->step = 7;
        } else {
            $this->step = 6;
        }
    }

    public function skipDocuments()
    {
        // Move to Review step
        if ($this->isNewResident()) {
            $this->step = 7;
        } else {
            $this->step = 6;
        }
    }

    public function removeDocument($type)
    {
        match ($type) {
            'formK' => $this->formK = null,
            'insurance' => $this->insurance = null,
            'strataForm' => $this->strataForm = null,
            'accessIntercom' => $this->accessIntercom = null,
            'accessFob' => $this->accessFob = null,
            'accessMailbox' => $this->accessMailbox = null,
            'accessKeys' => $this->accessKeys = null,
            default => null,
        };
    }

    // ==========================================
    // STEP 6 (EXISTING) / STEP 7 (NEW): SUBMIT
    // ==========================================

    public function submitRegistration()
    {
        try {
            $data = [
                'registration_category' => $this->registrationCategory,
                'user_type' => $this->userType,
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'status' => Registration::STATUS_PENDING,
            ];

            if ($this->isExistingResident()) {
                // Existing resident fields
                $data['site_id'] = $this->siteId;
                $data['unit_number'] = $this->unitNumber;
                $data['fob_number'] = $this->fobNumber ?: null;
                $data['intercom_code'] = $this->intercomCode ?: null;
            } else {
                // New resident fields
                $data['site_id'] = $this->selectedSiteId;
                $data['unit_number'] = $this->unitNumber;  // Unit they're moving into
                $data['street_number'] = $this->streetNumber;
                $data['address'] = $this->address;
                $data['city'] = $this->city;
                $data['province'] = $this->province;
                $data['country'] = $this->country;
                $data['postal_code'] = $this->postalCode;
                $data['move_in_date'] = $this->moveInDate;
                $data['parking_stalls'] = array_filter($this->parkingStalls);
                $data['license_plate'] = $this->licensePlate ?: null;
                $data['access_items'] = $this->accessItems;
            }

            $registration = Registration::create($data);

            // Save standard documents
            $this->saveDocument($registration, $this->formK, 'form_k');
            $this->saveDocument($registration, $this->insurance, 'insurance');
            $this->saveDocument($registration, $this->strataForm, 'strata_form');

            // Save access item documents (new residents)
            if ($this->isNewResident()) {
                $this->saveDocument($registration, $this->accessIntercom, 'access_intercom');
                $this->saveDocument($registration, $this->accessFob, 'access_fob');
                $this->saveDocument($registration, $this->accessMailbox, 'access_mailbox');
                $this->saveDocument($registration, $this->accessKeys, 'access_keys');
            }

            \Log::info('Registration created', [
                'public_id' => $registration->public_id,
                'category' => $this->registrationCategory,
            ]);

            // Send confirmation email
            \Mail::to($this->email)->queue(new \App\Mail\RegistrationSubmittedMail($registration));

            return redirect()->route('kiosk.resident.register.success', [
                'id' => $registration->public_id
            ]);
        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred. Please try again.';
            \Log::error('Registration failed', [
                'error' => $e->getMessage(),
                'email' => $this->email,
            ]);
        }
    }

    private function saveDocument($registration, $file, $collection)
    {
        if ($file) {
            $registration->addMedia($file->getRealPath())
                ->usingFileName($file->getClientOriginalName())
                ->toMediaCollection($collection);
        }
    }

    // ==========================================
    // NAVIGATION
    // ==========================================

    public function goBack()
    {
        if ($this->step > 1) {
            $this->step--;
            $this->errorMessage = '';
        } elseif ($this->step === 1 && $this->registrationCategory) {
            // Go back to category selection
            $this->registrationCategory = '';
        }
    }

    public function goBackToCategory()
    {
        $this->registrationCategory = '';
        $this->step = 1;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->userType = '';
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->unitNumber = '';
        $this->fobNumber = '';
        $this->intercomCode = '';
        $this->streetNumber = '';
        $this->address = '';
        $this->apartmentNumber = '';
        $this->city = '';
        $this->province = '';
        $this->postalCode = '';
        $this->selectedSiteId = null;
        $this->moveInDate = null;
        $this->parkingStalls = [];
        $this->licensePlate = '';
        $this->accessItems = [];
        $this->formK = null;
        $this->insurance = null;
        $this->strataForm = null;
        $this->accessIntercom = null;
        $this->accessFob = null;
        $this->accessMailbox = null;
        $this->accessKeys = null;
        $this->otpCode = '';
        $this->otpSent = false;
        $this->emailVerified = false;
        $this->errorMessage = '';
    }

    // ==========================================
    // HELPERS
    // ==========================================

    public function getTotalSteps(): int
    {
        return $this->isNewResident() ? 7 : 6;
    }

    public function getStepLabels(): array
    {
        if ($this->isNewResident()) {
            return [
                1 => 'Type',
                2 => 'Info',
                3 => 'Verify',
                4 => 'Address',
                5 => 'Building',
                6 => 'Docs',
                7 => 'Review',
            ];
        }

        return [
            1 => 'Type',
            2 => 'Info',
            3 => 'Verify',
            4 => 'Access',
            5 => 'Docs',
            6 => 'Review',
        ];
    }

    public function render()
    {
        return view('livewire.kiosk.create-resident-registration')
            ->layout('layouts.kiosk', ['showBack' => true, 'title' => 'Register']);
    }
}
