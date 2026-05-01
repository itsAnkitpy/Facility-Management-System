<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Registration;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class UpdateRegistration extends Component
{
    use WithFileUploads;
    use DetectsBookingContext;

    // Multi-step flow
    public $step = 1;
    public const STEP_FIND = 1;        // Enter Registration ID
    public const STEP_VERIFY = 2;       // Enter email + OTP
    public const STEP_EDIT = 3;         // Edit all info
    public const STEP_DOCUMENTS = 4;    // Edit documents
    public const STEP_REVIEW = 5;       // Review & submit

    // Registration lookup
    public $registrationId = '';
    public $registration = null;

    // OTP verification
    public $email = '';
    public $otpCode = '';
    public $otpSent = false;

    // SMS OTP support
    public string $otpChannel = 'email';  // 'email' or 'sms'
    public string $registrationPhone = '';  // Phone from registration record
    public bool $showEmailFallback = false;
    public string $smsError = '';

    // Editable fields
    public $name = '';
    public $phone = '';
    public $unitNumber = '';
    public $fobNumber = '';
    public $intercomCode = '';

    // Document uploads (optional replacements)
    public $formK;
    public $insurance;
    public $strataForm;

    // Existing documents info
    public $existingFormK = null;
    public $existingInsurance = null;
    public $existingStrataForm = null;

    // UI state
    public $errorMessage = '';
    public $adminRemarks = '';

    protected $rules = [
        'registrationId' => 'required|string',
        'email' => 'required|email',
        'otpCode' => 'required|digits:6',
        'name' => 'required|min:2|max:255',
        'phone' => 'required|min:6|max:50',
        'unitNumber' => 'required|max:50',
        'fobNumber' => 'nullable|max:100',
        'intercomCode' => 'nullable|max:100',
    ];

    public function mount()
    {
        // Dashboard context: Auto-find user's registration
        if ($this->isDashboardContext()) {
            $user = Auth::user();
            $this->registration = Registration::where('user_id', $user->id)->first();

            if ($this->registration) {
                $this->registrationId = $this->registration->public_id;
                $this->email = $this->registration->email;
                $this->adminRemarks = $this->registration->admin_remarks ?? '';

                // Skip OTP for authenticated users - go directly to edit
                $this->loadRegistrationData();
                $this->step = self::STEP_EDIT;
            } else {
                $this->errorMessage = 'No registration found for your account.';
            }
        }
    }

    // Step 1: Find Registration
    public function findRegistration()
    {
        $this->validate([
            'registrationId' => 'required|string',
        ]);

        $this->registration = Registration::where('public_id', strtoupper(trim($this->registrationId)))->first();

        if (!$this->registration) {
            $this->errorMessage = 'Registration not found. Please check your ID and try again.';
            return;
        }

        // Check if registration can be edited
        if ($this->registration->status === Registration::STATUS_APPROVED) {
            $this->errorMessage = 'This registration has already been approved and cannot be modified.';
            return;
        }

        $this->errorMessage = '';
        $this->email = $this->registration->email;
        $this->registrationPhone = $this->registration->phone;
        $this->adminRemarks = $this->registration->admin_remarks ?? '';
        $this->step = self::STEP_VERIFY;
    }

    // Step 2: Send OTP
    public function sendOtp()
    {
        try {
            $otpService = app(OtpService::class);

            if ($this->otpChannel === 'sms') {
                \Log::info('Update Registration OTP: Attempting SMS', [
                    'phone' => substr($this->registrationPhone, 0, -4) . '****',
                ]);

                $otpService->generate(
                    $this->registrationPhone,
                    OtpService::TYPE_REGISTRATION,
                    OtpService::CHANNEL_SMS
                );

                \Log::info('Update Registration OTP: SMS sent successfully');
            } else {
                \Log::info('Update Registration OTP: Attempting email', [
                    'email' => $this->email,
                ]);

                $otpService->generate(
                    $this->email,
                    OtpService::TYPE_REGISTRATION,
                    OtpService::CHANNEL_EMAIL
                );

                \Log::info('Update Registration OTP: Email sent successfully');
            }

            $this->otpSent = true;
            $this->smsError = '';
            $this->showEmailFallback = false;
            $this->errorMessage = '';
        } catch (\Exception $e) {
            \Log::error('Update Registration OTP: Failed', [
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
            $recipient = $this->otpChannel === 'sms' ? $this->registrationPhone : $this->email;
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
            $recipient = $this->otpChannel === 'sms' ? $this->registrationPhone : $this->email;
            $otpService->verify($recipient, $this->otpCode, $this->otpChannel);
            $this->errorMessage = '';

            // Load current values for editing
            $this->loadRegistrationData();

            $this->step = self::STEP_EDIT;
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

    // Load registration data into form fields
    private function loadRegistrationData()
    {
        $this->name = $this->registration->name;
        $this->phone = $this->registration->phone;
        $this->unitNumber = $this->registration->unit_number;
        $this->fobNumber = $this->registration->fob_number ?? '';
        $this->intercomCode = $this->registration->intercom_code ?? '';

        // Load existing documents info
        $formKMedia = $this->registration->getFirstMedia('form_k');
        $insuranceMedia = $this->registration->getFirstMedia('insurance');
        $strataMedia = $this->registration->getFirstMedia('strata_form');

        $this->existingFormK = $formKMedia ? $formKMedia->file_name : null;
        $this->existingInsurance = $insuranceMedia ? $insuranceMedia->file_name : null;
        $this->existingStrataForm = $strataMedia ? $strataMedia->file_name : null;
    }

    // Step 3: Submit edited info
    public function submitInfo()
    {
        $this->validate([
            'name' => 'required|min:2|max:255',
            'phone' => 'required|min:6|max:50',
            'unitNumber' => 'required|max:50',
            'fobNumber' => 'nullable|max:100',
            'intercomCode' => 'nullable|max:100',
        ]);

        $this->step = self::STEP_DOCUMENTS;
    }

    // Step 4: Submit documents
    public function submitDocuments()
    {
        $this->step = self::STEP_REVIEW;
    }

    public function skipDocuments()
    {
        $this->step = self::STEP_REVIEW;
    }

    // Remove newly uploaded file
    public function removeDocument($type)
    {
        match ($type) {
            'formK' => $this->formK = null,
            'insurance' => $this->insurance = null,
            'strataForm' => $this->strataForm = null,
            default => null,
        };
    }

    // Step 5: Submit all changes
    public function submitUpdate()
    {
        try {
            // Update registration fields
            $this->registration->update([
                'name' => $this->name,
                'phone' => $this->phone,
                'unit_number' => $this->unitNumber,
                'fob_number' => $this->fobNumber ?: null,
                'intercom_code' => $this->intercomCode ?: null,
            ]);

            // Replace documents if new ones uploaded
            if ($this->formK) {
                $this->registration->clearMediaCollection('form_k');
                $this->registration->addMedia($this->formK->getRealPath())
                    ->usingFileName($this->formK->getClientOriginalName())
                    ->toMediaCollection('form_k');
            }

            if ($this->insurance) {
                $this->registration->clearMediaCollection('insurance');
                $this->registration->addMedia($this->insurance->getRealPath())
                    ->usingFileName($this->insurance->getClientOriginalName())
                    ->toMediaCollection('insurance');
            }

            if ($this->strataForm) {
                $this->registration->clearMediaCollection('strata_form');
                $this->registration->addMedia($this->strataForm->getRealPath())
                    ->usingFileName($this->strataForm->getClientOriginalName())
                    ->toMediaCollection('strata_form');
            }

            // Mark as resubmitted (status back to pending)
            if (
                $this->registration->status === Registration::STATUS_REQUIRES_REUPLOAD ||
                $this->registration->status === Registration::STATUS_REJECTED
            ) {
                $this->registration->update([
                    'status' => Registration::STATUS_PENDING,
                    'admin_remarks' => null,
                ]);

                // Also update user status back to pending
                if ($this->registration->user) {
                    $this->registration->user->update(['status' => 'pending']);
                }
            }

            \Log::info('Registration updated', [
                'public_id' => $this->registration->public_id,
                'new_documents' => [
                    'form_k' => $this->formK ? 'replaced' : 'kept',
                    'insurance' => $this->insurance ? 'replaced' : 'kept',
                    'strata_form' => $this->strataForm ? 'replaced' : 'kept',
                ],
            ]);

            // Send confirmation email
            \Mail::to($this->email)->queue(new \App\Mail\RegistrationSubmittedMail($this->registration->fresh()));

            // Context-aware redirect
            if ($this->isDashboardContext()) {
                session()->flash('success', 'Your registration has been updated successfully.');
                return redirect()->route('user.dashboard');
            }

            return redirect()->route('kiosk.resident.register.success', [
                'id' => $this->registration->public_id
            ]);
        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred. Please try again.';
            \Log::error('Registration update failed', [
                'error' => $e->getMessage(),
                'registration_id' => $this->registration->public_id,
            ]);
        }
    }

    // Navigation
    public function goBack()
    {
        // Dashboard users can't go back past edit step
        if ($this->isDashboardContext() && $this->step <= self::STEP_EDIT) {
            return redirect()->route('user.dashboard');
        }

        if ($this->step > 1) {
            $this->step--;
            $this->errorMessage = '';
        }
    }

    public function render()
    {
        return view('livewire.kiosk.update-registration', [
            'isDashboard' => $this->isDashboardContext(),
        ])->layout($this->getContextLayout(), ['showBack' => true, 'title' => 'Update Registration']);
    }
}
