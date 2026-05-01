<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Issue;
use App\Models\IssueCategory;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateIssue extends Component
{
    use WithFileUploads, DetectsBookingContext;

    // Multi-step wizard
    public $step = 1;
    public const STEP_TYPE = 1;        // Select Outside/Inside Unit
    public const STEP_DETAILS = 2;     // Category, Description
    public const STEP_INFO = 3;        // Personal Info + OTP (if inside)
    public const STEP_REVIEW = 4;      // Review & Submit

    // Context awareness (set in mount, locked for Livewire hydration)
    #[Locked]
    public bool $isDashboard = false;

    // Issue type
    public $issueType = ''; // 'outside' or 'inside'

    // Issue details
    public $categoryId = '';
    public $description = '';
    public $occurredAt = '';

    // Reporter info
    public $name = '';
    public $email = '';
    public $phone = '';
    public $unitNumber = '';

    // OTP (for inside unit only — kiosk context)
    public $otpCode = '';
    public $otpSent = false;
    public $otpVerified = false;

    // SMS OTP support
    public string $otpChannel = 'email';  // 'email' or 'sms'
    public bool $showEmailFallback = false;
    public string $smsError = '';

    // File uploads
    public $attachments = [];

    // UI state
    public $errorMessage = '';
    public $categories = [];

    // ==========================================
    // MOUNT: Resolve context + prefill for dashboard
    // ==========================================

    public function mount(string $context = 'kiosk')
    {
        $this->isDashboard = $this->resolveContext($context);

        // Dashboard: prefill reporter info from registration (preferred) or user
        if ($this->isDashboard) {
            $user = Auth::user();
            $this->autoFillUserDetails($user);
        }
    }

    /**
     * Auto-fill user details from their registration in dashboard context.
     * Matches booking parity: registration (approved) > Auth::user() fallback.
     */
    private function autoFillUserDetails($user): void
    {
        $registration = \App\Models\Registration::where('email', $user->email)
            ->where('status', 'approved')
            ->first();

        if ($registration) {
            $this->name = $registration->name ?? '';
            $this->email = $user->email ?? '';
            $this->phone = $registration->phone ?? '';
            $this->unitNumber = $registration->unit_number ?? '';
        } else {
            // Fall back to user data
            $this->name = $user->name ?? '';
            $this->email = $user->email ?? '';
            $this->phone = $user->phone ?? '';
            $this->unitNumber = $user->unit_number ?? '';
        }
    }

    // ==========================================
    // STEP 1: Select Issue Type
    // ==========================================

    public function selectType($type)
    {
        $this->issueType = $type;
        $this->loadCategories();
        $this->step = self::STEP_DETAILS;
        $this->errorMessage = '';

        \Log::info('Issue type selected', ['type' => $type]);
    }

    private function loadCategories()
    {
        $this->categories = IssueCategory::active()
            ->byType($this->issueType)
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    // ==========================================
    // STEP 2: Details
    // ==========================================

    public function submitDetails()
    {
        // Use closure-based validation for tenant-aware exists check
        $this->validate([
            'categoryId' => [
                'required',
                function ($attribute, $value, $fail) {
                    $exists = IssueCategory::where('id', $value)->exists();
                    if (!$exists) {
                        $fail('The selected category is invalid.');
                    }
                },
            ],
            'description' => 'required|min:10|max:2000',
            'occurredAt' => 'nullable|date|before_or_equal:now',
        ]);

        $this->step = self::STEP_INFO;
        $this->errorMessage = '';
    }

    // ==========================================
    // STEP 3: Personal Info + OTP
    // ==========================================

    public function sendOtp()
    {
        $this->validate([
            'name' => 'required|min:2|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|min:6|max:50',
            'unitNumber' => 'required|max:50',
        ]);

        try {
            $otpService = app(OtpService::class);

            if ($this->otpChannel === 'sms') {
                // Validate phone is provided for SMS
                if (empty($this->phone)) {
                    $this->smsError = 'Phone number is required for SMS verification.';
                    $this->showEmailFallback = true;
                    return;
                }

                \Log::info('Issue OTP: Attempting SMS', [
                    'phone' => substr($this->phone, 0, -4) . '****',
                ]);

                $otpService->generate(
                    $this->phone,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_SMS
                );

                \Log::info('Issue OTP: SMS sent successfully');
            } else {
                \Log::info('Issue OTP: Attempting email', [
                    'email' => $this->email,
                ]);

                $otpService->generate(
                    $this->email,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_EMAIL
                );

                \Log::info('Issue OTP: Email sent successfully');
            }

            $this->otpSent = true;
            $this->smsError = '';
            $this->showEmailFallback = false;
            $this->errorMessage = '';
        } catch (\Exception $e) {
            \Log::error('Issue OTP: Failed', [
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
            $otpService->resend($recipient, OtpService::TYPE_ISSUE, $this->otpChannel);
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
            $this->otpVerified = true;
            $this->errorMessage = '';
            $this->step = self::STEP_REVIEW;

            \Log::info('Issue OTP verified', [
                'channel' => $this->otpChannel,
                'recipient' => $this->otpChannel === 'sms' ? substr($this->phone, 0, -4) . '****' : $this->email,
            ]);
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

    public function submitInfo()
    {
        $this->validate([
            'name' => 'required|min:2|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|min:6|max:50',
            'unitNumber' => 'required|max:50',
        ]);

        // OUTSIDE unit: no OTP needed — go directly to review
        if ($this->issueType === 'outside') {
            $this->step = self::STEP_REVIEW;
            $this->errorMessage = '';
        }
        // INSIDE unit: OTP is required (both kiosk and dashboard)
        // The sendOtp button will be shown in the view
    }

    // ==========================================
    // STEP 4: Submit
    // ==========================================

    public function submitIssue()
    {
        try {
            $category = IssueCategory::find($this->categoryId);

            $issueData = [
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'unit_number' => $this->unitNumber,
                'issue_category_id' => $this->categoryId,
                'type' => $this->issueType,
                'description' => $this->description,
                'occurred_at' => $this->occurredAt ?: null,
                'status' => Issue::STATUS_OPEN,
                'site_id' => $this->getContextSiteId(),
            ];

            // Dashboard: stamp user ownership
            if ($this->isDashboard) {
                $issueData['user_id'] = Auth::id();
            }

            $issue = Issue::create($issueData);

            // Handle file uploads
            if (!empty($this->attachments)) {
                foreach ($this->attachments as $file) {
                    $issue->addMedia($file->getRealPath())
                        ->usingFileName($file->getClientOriginalName())
                        ->toMediaCollection('attachments');
                }
            }

            \Log::info('Issue created', [
                'public_id' => $issue->public_id,
                'type' => $issue->type,
                'category' => $category->name,
                'context' => $this->isDashboard ? 'dashboard' : 'kiosk',
            ]);

            // Confirmation email is sent automatically by Issue::created event

            // Dashboard: redirect to My Requests list with flash
            if ($this->isDashboard) {
                session()->flash('issue_created', true);
                session()->flash('issue_public_id', $issue->public_id);
                return redirect()->route('user.issues');
            }

            // Kiosk: redirect to success page
            return redirect()->route('kiosk.issue.success', ['id' => $issue->public_id]);

        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred. Please try again.';
            \Log::error('Issue creation failed', ['error' => $e->getMessage()]);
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

            // Reset OTP if going back from step 3
            if ($this->step === self::STEP_DETAILS) {
                $this->otpSent = false;
                $this->otpVerified = false;
                $this->otpCode = '';
                $this->otpChannel = 'email';
                $this->smsError = '';
                $this->showEmailFallback = false;
            }
        }
    }

    public function removeAttachment($index)
    {
        if (isset($this->attachments[$index])) {
            unset($this->attachments[$index]);
            $this->attachments = array_values($this->attachments);
        }
    }

    // ==========================================
    // HELPERS
    // ==========================================

    public function getSelectedCategory()
    {
        if (!$this->categoryId) {
            return null;
        }
        return IssueCategory::find($this->categoryId);
    }

    public function render()
    {
        return view('livewire.kiosk.create-issue', [
            'selectedCategory' => $this->getSelectedCategory(),
        ])->layout($this->getContextLayout(), ['showBack' => true, 'title' => 'Report Issue']);
    }
}
