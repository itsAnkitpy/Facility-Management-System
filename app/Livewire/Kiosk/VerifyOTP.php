<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Locked;

class VerifyOTP extends Component
{
    use DetectsBookingContext;

    // Form fields
    public string $email = '';
    public string $phoneNumber = '';
    public string $otp = '';

    // OTP channel selection: 'email' or 'sms'
    public string $otpChannel = 'email';

    // UI state
    public bool $otpSent = false;
    public int $cooldown = 0;
    public string $error = '';
    public string $smsError = '';
    public bool $showEmailFallback = false;

    // Cache context
    #[Locked]
    public bool $isDashboard = false;

    public function mount(string $context = 'kiosk'): void
    {
        $this->isDashboard = $this->resolveContext($context);

        // Dashboard users: pre-fill email from auth
        if ($this->isDashboard) {
            $user = Auth::user();
            $this->email = $user?->email ?? '';
        }
    }

    protected function rules(): array
    {
        $rules = [
            'email' => 'required|email', // Always required for booking confirmations
            'otp' => 'required|digits:6',
        ];

        if ($this->otpChannel === 'sms') {
            $rules['phoneNumber'] = ['required', 'regex:/^\+[1-9]\d{6,14}$/'];
        }

        return $rules;
    }


    protected function messages(): array
    {
        return [
            'phoneNumber.regex' => 'Please enter a valid phone number with country code (e.g., +1 416 555 1234)',
            'phoneNumber.required' => 'Phone number is required for SMS verification.',
            'email.required' => 'Email is required for booking confirmations.',
            'email.email' => 'Please enter a valid email address.',
        ];
    }

    /**
     * Switch OTP channel (email/sms)
     */
    public function updatedOtpChannel(): void
    {
        // Clear errors when switching channels
        $this->error = '';
        $this->smsError = '';
        $this->showEmailFallback = false;
    }

    /**
     * Switch to email verification (fallback from SMS)
     */
    public function switchToEmail(): void
    {
        $this->otpChannel = 'email';
        $this->showEmailFallback = false;
        $this->smsError = '';
        $this->error = '';
    }

    public function sendOTP(): void
    {
        // Validate based on channel - email is always required for confirmations
        if ($this->otpChannel === 'sms') {
            $this->validate([
                'email' => 'required|email',
                'phoneNumber' => ['required', 'regex:/^\+[1-9]\d{6,14}$/'],
            ]);
        } else {
            $this->validate(['email' => 'required|email']);
        }

        try {
            // Ensure tenant context
            if (!app()->bound('currentTenant') || !app('currentTenant')) {
                throw new \Exception('Tenant context not available');
            }

            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->phoneNumber : $this->email;

            \Log::info('OTP Send START', [
                'recipient' => $this->otpChannel === 'sms'
                    ? substr($this->phoneNumber, 0, -4) . '****'
                    : $this->email,
                'channel' => $this->otpChannel,
                'tenant_id' => app('currentTenant')?->id,
            ]);

            // Generate OTP using new array-based API
            $result = $otpService->generate(
                $recipient,
                OtpService::TYPE_BOOKING,
                $this->otpChannel
            );

            if ($result['success']) {
                $this->otpSent = true;
                $this->cooldown = 60;
                $this->error = '';
                $this->smsError = '';
                $this->showEmailFallback = false;

                // Store recipient info in session for verification
                session([
                    'kiosk_otp_recipient' => $recipient,
                    'kiosk_otp_channel' => $this->otpChannel,
                ]);

                \Log::info('OTP Send SUCCESS', [
                    'channel' => $this->otpChannel,
                    'recipient' => $this->otpChannel === 'sms'
                        ? substr($this->phoneNumber, 0, -4) . '****'
                        : $this->email,
                ]);
            } else {
                // Handle failure
                if ($this->otpChannel === 'sms') {
                    $this->smsError = $result['error'] ?? 'Failed to send SMS.';
                    $this->showEmailFallback = $result['suggestEmail'] ?? false;
                } else {
                    $this->error = $result['error'] ?? 'Failed to send email.';
                }

                \Log::warning('OTP Send FAILED', [
                    'channel' => $this->otpChannel,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }

        } catch (\Exception $e) {
            $this->error = 'Failed to send OTP: ' . $e->getMessage();
            \Log::error('OTP Send Exception', [
                'channel' => $this->otpChannel,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function verifyOTP()
    {
        $this->validate(['otp' => 'required|digits:6']);

        try {
            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->phoneNumber : $this->email;

            \Log::info('OTP Verify START', [
                'channel' => $this->otpChannel,
                'recipient' => $this->otpChannel === 'sms'
                    ? substr($this->phoneNumber, 0, -4) . '****'
                    : $this->email,
                'tenant_id' => app('currentTenant')?->id,
            ]);

            // Verify OTP using new array-based API
            $result = $otpService->verify($recipient, $this->otp, $this->otpChannel);

            if ($result['success']) {
                session(['kiosk_verified_email' => $this->email]);

                \Log::info('OTP Verify SUCCESS', [
                    'channel' => $this->otpChannel,
                ]);

                $createRoute = $this->isDashboard ? 'user.book.create' : 'kiosk.create-booking';
                return redirect()->route($createRoute);
            } else {
                $this->error = $result['error'] ?? 'Invalid OTP code.';
                $this->otp = '';

                \Log::warning('OTP Verify FAILED', [
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }

        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            $this->otp = '';
            \Log::error('OTP Verify Exception', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function resend(): void
    {
        if ($this->cooldown > 0) {
            return;
        }

        try {
            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->phoneNumber : $this->email;

            $result = $otpService->resend(
                $recipient,
                OtpService::TYPE_BOOKING,
                $this->otpChannel
            );

            if ($result['success']) {
                $this->cooldown = 60;
                $this->error = '';
            } else {
                $this->error = $result['error'] ?? 'Failed to resend OTP.';
            }

        } catch (\Exception $e) {
            $this->error = 'Failed to resend: ' . $e->getMessage();
        }
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.verify-o-t-p')
            ->layout($layout, ['showBack' => true]);
    }
}
