<?php

namespace App\Services;

use Twilio\Rest\Client;
use Twilio\Exceptions\TwilioException;
use Illuminate\Support\Facades\Log;

/**
 * TwilioService - Wrapper for Twilio Verify API
 * 
 * This service handles all SMS OTP operations via Twilio's Verify API.
 * It provides:
 * - Sending verification codes via SMS
 * - Checking verification codes
 * - Test mode for local development (no real SMS sent)
 * - Structured error responses with user-friendly messages
 * 
 * @see https://www.twilio.com/docs/verify/api
 */
class TwilioService
{
    protected ?Client $client = null;
    protected string $verifyServiceSid = '';
    protected bool $testMode = false;

    public function __construct()
    {
        $this->testMode = (bool) config('twilio.test_mode', false);
        $this->verifyServiceSid = (string) (config('twilio.verify_service_sid') ?? '');

        // Only initialize client if credentials are configured
        $sid = config('twilio.account_sid');
        $token = config('twilio.auth_token');

        if ($sid && $token) {
            $this->client = new Client($sid, $token);
        }
    }

    /**
     * Send OTP via Twilio Verify API.
     * 
     * @param string $phoneNumber E.164 format (+1234567890)
     * @param string $channel 'sms' or 'call'
     * @return array{success: bool, error?: string, suggestEmail?: bool, errorCode?: int}
     */
    public function sendVerification(string $phoneNumber, string $channel = 'sms'): array
    {
        // Check if configured
        if (!$this->client) {
            Log::warning('Twilio client not configured - missing credentials');
            return [
                'success' => false,
                'error' => 'SMS service is not configured. Please use email verification.',
                'suggestEmail' => true,
            ];
        }

        if (empty($this->verifyServiceSid)) {
            Log::warning('Twilio Verify Service SID not configured');
            return [
                'success' => false,
                'error' => 'SMS service is not configured. Please use email verification.',
                'suggestEmail' => true,
            ];
        }

        // Test mode - simulate success without API call
        if ($this->testMode) {
            Log::info('🔐 [TEST MODE] Twilio OTP would be sent', [
                'phone' => $phoneNumber,
                'channel' => $channel,
            ]);
            return ['success' => true];
        }

        try {
            $verification = $this->client->verify->v2
                ->services($this->verifyServiceSid)
                ->verifications
                ->create($phoneNumber, $channel);

            Log::info('Twilio OTP sent', [
                'phone' => $this->maskPhone($phoneNumber),
                'status' => $verification->status,
                'channel' => $channel,
            ]);

            return [
                'success' => $verification->status === 'pending',
            ];

        } catch (TwilioException $e) {
            return $this->handleTwilioError($e, $phoneNumber);
        }
    }

    /**
     * Verify OTP code via Twilio Verify API.
     * 
     * @param string $phoneNumber E.164 format
     * @param string $code 6-digit code entered by user
     * @return array{success: bool, error?: string}
     */
    public function checkVerification(string $phoneNumber, string $code): array
    {
        if (!$this->client || empty($this->verifyServiceSid)) {
            Log::warning('Twilio client not configured for verification check');
            return [
                'success' => false,
                'error' => 'SMS verification service is not available.',
            ];
        }

        // Test mode - accept magic code "123456"
        if ($this->testMode) {
            $isValid = $code === '123456';
            Log::info('🔐 [TEST MODE] Twilio OTP verification', [
                'phone' => $phoneNumber,
                'code' => $code,
                'valid' => $isValid,
            ]);

            if (!$isValid) {
                return [
                    'success' => false,
                    'error' => 'Invalid OTP code. In test mode, use code: 123456',
                ];
            }

            return ['success' => true];
        }

        try {
            $verificationCheck = $this->client->verify->v2
                ->services($this->verifyServiceSid)
                ->verificationChecks
                ->create([
                    'to' => $phoneNumber,
                    'code' => $code,
                ]);

            $isApproved = $verificationCheck->status === 'approved';

            Log::info('Twilio OTP verification result', [
                'phone' => $this->maskPhone($phoneNumber),
                'status' => $verificationCheck->status,
                'approved' => $isApproved,
            ]);

            if (!$isApproved) {
                return [
                    'success' => false,
                    'error' => 'Invalid or expired OTP code. Please try again.',
                ];
            }

            return ['success' => true];

        } catch (TwilioException $e) {
            $code = $e->getCode();

            // Handle specific verification check errors
            if ($code === 60202) {
                return [
                    'success' => false,
                    'error' => 'Maximum verification attempts exceeded. Please request a new code.',
                ];
            }

            Log::error('Twilio verification check failed', [
                'phone' => $this->maskPhone($phoneNumber),
                'error' => $e->getMessage(),
                'code' => $code,
            ]);

            return [
                'success' => false,
                'error' => 'Verification failed. Please try again.',
            ];
        }
    }

    /**
     * Check if Twilio is properly configured and ready to use.
     */
    public function isConfigured(): bool
    {
        return $this->client !== null && !empty($this->verifyServiceSid);
    }

    /**
     * Check if running in test mode.
     */
    public function isTestMode(): bool
    {
        return $this->testMode;
    }

    /**
     * Map Twilio error codes to user-friendly messages.
     * 
     * @see https://www.twilio.com/docs/api/errors
     */
    private function handleTwilioError(TwilioException $e, string $phoneNumber): array
    {
        $code = $e->getCode();

        // Twilio Verify API error codes
        $errorMap = [
            60200 => [
                'message' => 'Invalid phone number format. Please include country code (e.g., +1 for Canada).',
                'suggestEmail' => false,
            ],
            60203 => [
                'message' => 'This phone number cannot receive SMS. It may be a landline.',
                'suggestEmail' => true,
            ],
            60205 => [
                'message' => 'This is not a valid mobile phone number.',
                'suggestEmail' => true,
            ],
            60212 => [
                'message' => 'Too many verification attempts. Please wait 10 minutes and try again.',
                'suggestEmail' => false,
            ],
            60223 => [
                'message' => 'This phone number has been blocked. Please use email verification.',
                'suggestEmail' => true,
            ],
            60410 => [
                'message' => 'Verification service is temporarily unavailable. Please try email.',
                'suggestEmail' => true,
            ],
            20003 => [
                'message' => 'SMS service authentication failed. Please contact support.',
                'suggestEmail' => true,
            ],
            20404 => [
                'message' => 'SMS service configuration error. Please contact support.',
                'suggestEmail' => true,
            ],
        ];

        $errorInfo = $errorMap[$code] ?? [
            'message' => 'Failed to send SMS. Please try email verification instead.',
            'suggestEmail' => true,
        ];

        Log::warning('Twilio OTP send failed', [
            'phone' => $this->maskPhone($phoneNumber),
            'code' => $code,
            'twilio_message' => $e->getMessage(),
            'user_message' => $errorInfo['message'],
        ]);

        return [
            'success' => false,
            'error' => $errorInfo['message'],
            'suggestEmail' => $errorInfo['suggestEmail'],
            'errorCode' => $code,
        ];
    }

    /**
     * Mask phone number for logging (privacy protection).
     * 
     * Example: +14165551234 -> +1416555****
     */
    private function maskPhone(string $phone): string
    {
        $length = strlen($phone);
        if ($length <= 4) {
            return '****';
        }
        return substr($phone, 0, $length - 4) . '****';
    }
}
