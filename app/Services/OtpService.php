<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\BookingOtpMail;
use App\Mail\CancellationOtpMail;

/**
 * OtpService - Handles OTP generation and verification
 * 
 * Supports both Email and SMS channels for OTP delivery.
 * 
 * Features:
 * - Rate limiting: 3 OTPs per hour per recipient
 * - Brute-force protection: 5 attempts max
 * - 5-minute expiry
 * - One-time use
 * - Multi-channel support (email/sms)
 */
class OtpService
{
    // OTP Types
    public const TYPE_BOOKING = 'booking';
    public const TYPE_CANCELLATION = 'cancellation';
    public const TYPE_REGISTRATION = 'registration';
    public const TYPE_ISSUE = 'issue';

    // OTP Channels
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_SMS = 'sms';

    protected TwilioService $twilioService;

    public function __construct(TwilioService $twilioService)
    {
        $this->twilioService = $twilioService;
    }

    /**
     * Generate and send OTP via email or SMS.
     *
     * @param string $recipient Email address or phone number (E.164 format for SMS)
     * @param string $type OTP type constant
     * @param string $channel 'email' or 'sms'
     * @param string $context Optional context (e.g., booking ID)
     * @return array{success: bool, code?: string, error?: string, suggestEmail?: bool}
     * @throws \Exception For email channel failures
     */
    public function generate(
        string $recipient,
        string $type = self::TYPE_BOOKING,
        string $channel = self::CHANNEL_EMAIL,
        string $context = ''
    ): array {
        // Rate limiting: max 3 OTPs per hour per recipient
        $rateLimitKey = "otp_rate_limit_{$recipient}";
        $attempts = Cache::get($rateLimitKey, 0);

        if ($attempts >= 3) {
            return [
                'success' => false,
                'error' => 'Too many OTP requests. Please try again in one hour.',
            ];
        }

        if ($channel === self::CHANNEL_SMS) {
            return $this->generateSmsOtp($recipient, $rateLimitKey, $attempts);
        }

        return $this->generateEmailOtp($recipient, $type, $context, $rateLimitKey, $attempts);
    }

    /**
     * Generate and send OTP via SMS using Twilio.
     */
    private function generateSmsOtp(string $phoneNumber, string $rateLimitKey, int $attempts): array
    {
        // Check if Twilio is configured
        if (!$this->twilioService->isConfigured() && !$this->twilioService->isTestMode()) {
            return [
                'success' => false,
                'error' => 'SMS service is not configured. Please use email verification.',
                'suggestEmail' => true,
            ];
        }

        // Send via Twilio Verify API
        $result = $this->twilioService->sendVerification($phoneNumber);

        if ($result['success']) {
            // Increment rate limit counter (expires in 1 hour)
            Cache::put($rateLimitKey, $attempts + 1, 3600);

            // Store that this phone is awaiting SMS verification
            Cache::put("otp_channel_{$phoneNumber}", 'sms', 600); // 10 min expiry

            Log::info('SMS OTP sent', [
                'phone' => substr($phoneNumber, 0, -4) . '****',
                'attempts' => $attempts + 1,
            ]);
        }

        return $result;
    }

    /**
     * Generate and send OTP via Email (existing logic).
     */
    private function generateEmailOtp(
        string $email,
        string $type,
        string $context,
        string $rateLimitKey,
        int $attempts
    ): array {
        try {
            // Generate 6-digit code
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Store in cache for 5 minutes
            Cache::put("otp_{$email}", $code, 300);

            // Increment rate limit counter (expires in 1 hour)
            Cache::put($rateLimitKey, $attempts + 1, 3600);

            // Store channel for verification
            Cache::put("otp_channel_{$email}", 'email', 300);

            // Send email
            $mailable = $this->createMailable($type, $code, $context);
            Mail::to($email)->send($mailable);

            Log::info('Email OTP sent', [
                'email' => $email,
                'type' => $type,
                'attempts' => $attempts + 1,
            ]);

            return [
                'success' => true,
                'code' => $code, // For testing - should be removed in production
            ];

        } catch (\Exception $e) {
            Log::error('Email OTP failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send email. Please try again.',
            ];
        }
    }

    /**
     * Create the appropriate mailable based on OTP type.
     */
    private function createMailable(string $type, string $code, string $context = ''): \Illuminate\Mail\Mailable
    {
        return match ($type) {
            self::TYPE_CANCELLATION => new CancellationOtpMail($code, $context),
            self::TYPE_REGISTRATION => new \App\Mail\RegistrationOtpMail($code),
            self::TYPE_ISSUE => new \App\Mail\IssueOtpMail($code),
            default => new BookingOtpMail($code),
        };
    }

    /**
     * Verify OTP code for email or SMS.
     *
     * @param string $recipient Email or phone number
     * @param string $code User-entered code
     * @param string $channel 'email' or 'sms' (optional, auto-detected from cache)
     * @return array{success: bool, error?: string}
     */
    public function verify(string $recipient, string $code, string $channel = ''): array
    {
        // Auto-detect channel if not provided
        if (empty($channel)) {
            $channel = Cache::get("otp_channel_{$recipient}", self::CHANNEL_EMAIL);
        }

        if ($channel === self::CHANNEL_SMS) {
            return $this->verifySmsOtp($recipient, $code);
        }

        return $this->verifyEmailOtp($recipient, $code);
    }

    /**
     * Verify SMS OTP via Twilio.
     */
    private function verifySmsOtp(string $phoneNumber, string $code): array
    {
        $result = $this->twilioService->checkVerification($phoneNumber, $code);

        if ($result['success']) {
            // Clear rate limit on success
            Cache::forget("otp_rate_limit_{$phoneNumber}");
            Cache::forget("otp_channel_{$phoneNumber}");

            Log::info('SMS OTP verified', [
                'phone' => substr($phoneNumber, 0, -4) . '****',
            ]);
        }

        return $result;
    }

    /**
     * Verify Email OTP (existing logic with improved return type).
     */
    private function verifyEmailOtp(string $email, string $code): array
    {
        // Track failed verification attempts (prevent brute-force guessing)
        $failKey = "otp_fail_count_{$email}";
        $failCount = Cache::get($failKey, 0);
        $maxAttempts = 5;

        // Check if too many failed attempts
        if ($failCount >= $maxAttempts) {
            Cache::forget("otp_{$email}");
            Cache::forget($failKey);
            Cache::forget("otp_channel_{$email}");
            return [
                'success' => false,
                'error' => 'Too many failed attempts. Please request a new OTP.',
            ];
        }

        $storedCode = Cache::get("otp_{$email}");

        if (!$storedCode) {
            return [
                'success' => false,
                'error' => 'OTP has expired or does not exist. Please request a new one.',
            ];
        }

        if ($storedCode !== $code) {
            Cache::put($failKey, $failCount + 1, 300);
            $remaining = $maxAttempts - $failCount - 1;

            if ($remaining > 0) {
                return [
                    'success' => false,
                    'error' => "Invalid OTP code. {$remaining} attempt(s) remaining.",
                ];
            } else {
                Cache::forget("otp_{$email}");
                Cache::forget($failKey);
                Cache::forget("otp_channel_{$email}");
                return [
                    'success' => false,
                    'error' => 'Invalid OTP code. Too many failed attempts. Please request a new OTP.',
                ];
            }
        }

        // Success - Clear all related cache
        Cache::forget("otp_{$email}");
        Cache::forget("otp_rate_limit_{$email}");
        Cache::forget($failKey);
        Cache::forget("otp_channel_{$email}");

        return ['success' => true];
    }

    /**
     * Resend OTP (with same rate limiting).
     *
     * @param string $recipient Email or phone number
     * @param string $type OTP type
     * @param string $channel 'email' or 'sms'
     * @param string $context Optional context
     * @return array{success: bool, error?: string, suggestEmail?: bool}
     */
    public function resend(
        string $recipient,
        string $type = self::TYPE_BOOKING,
        string $channel = self::CHANNEL_EMAIL,
        string $context = ''
    ): array {
        if ($channel === self::CHANNEL_SMS) {
            // For SMS, just send a new verification (Twilio handles resend)
            return $this->twilioService->sendVerification($recipient);
        }

        // For email, check for existing OTP first
        $existingOtp = Cache::get("otp_{$recipient}");

        if ($existingOtp) {
            try {
                $mailable = $this->createMailable($type, $existingOtp, $context);
                Mail::to($recipient)->send($mailable);
                return ['success' => true];
            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'error' => 'Failed to resend email. Please try again.',
                ];
            }
        }

        // If OTP expired, generate a new one
        return $this->generate($recipient, $type, $channel, $context);
    }

    /**
     * Clear OTP for a recipient (useful for testing or admin override).
     */
    public function clear(string $recipient): void
    {
        Cache::forget("otp_{$recipient}");
        Cache::forget("otp_rate_limit_{$recipient}");
        Cache::forget("otp_fail_count_{$recipient}");
        Cache::forget("otp_channel_{$recipient}");
    }

    /**
     * Legacy method for backward compatibility.
     * 
     * @deprecated Use generate() with channel parameter instead
     * @throws \Exception
     */
    public function generateLegacy(string $email, string $type = self::TYPE_BOOKING, string $bookingId = ''): string
    {
        $result = $this->generate($email, $type, self::CHANNEL_EMAIL, $bookingId);

        if (!$result['success']) {
            throw new \Exception($result['error']);
        }

        return $result['code'] ?? '';
    }

    /**
     * Legacy method for backward compatibility.
     * 
     * @deprecated Use verify() with return array instead
     * @throws \Exception
     */
    public function verifyLegacy(string $email, string $code): bool
    {
        $result = $this->verify($email, $code, self::CHANNEL_EMAIL);

        if (!$result['success']) {
            throw new \Exception($result['error']);
        }

        return true;
    }
}
