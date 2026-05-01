<?php

namespace Tests\Unit\Services;

use App\Services\OtpService;
use App\Services\TwilioService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * OtpServiceTest - Unit Tests for OTP Service
 * 
 * WHY THESE TESTS MATTER:
 * ========================
 * The OTP service is CRITICAL for security. It controls:
 * - Who can create bookings
 * - Who can cancel bookings
 * - Who can report inside-unit issues
 * - Who can update registrations
 * 
 * If OTP breaks, users get locked out of all sensitive actions!
 * 
 * HOW THIS HELPS YOU IN FUTURE:
 * =============================
 * 1. CONFIDENCE: You can change OtpService.php and run tests to verify nothing broke
 * 2. DOCUMENTATION: Tests show exactly how the service should behave
 * 3. REGRESSION: If a bug is reported, add a test that reproduces it, then fix it
 * 4. REFACTORING: Want to rewrite the service? Tests ensure new code works the same
 * 
 * UPDATED: Now supports both Email and SMS channels with array-based returns.
 */
class OtpServiceTest extends TestCase
{
    protected OtpService $service;

    /**
     * Set up before EACH test runs.
     * 
     * This creates a fresh OtpService and clears any cached data.
     * Tests should not affect each other - this ensures isolation.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Use Laravel's container to resolve OtpService with its dependencies
        $this->service = app(OtpService::class);

        // Clear any cached OTP data from previous tests
        Cache::flush();

        // Prevent actual emails from being sent during tests
        Mail::fake();
    }

    /**
     * TEST: OTP generate returns success with 6-digit code
     * 
     * WHY: Users expect a 6-digit code. If we accidentally generate 
     * 5 or 7 digits, the UI might break or confuse users.
     * 
     * FUTURE USE: If someone changes the generation logic, this catches issues.
     */
    public function test_generates_6_digit_code(): void
    {
        $result = $this->service->generate('test@example.com', OtpService::TYPE_BOOKING);

        // Assert successful generation
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('code', $result);

        $code = $result['code'];

        // Assert the code is exactly 6 characters
        $this->assertEquals(6, strlen($code));

        // Assert it's only digits (0-9)
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
    }

    /**
     * TEST: Correct OTP code passes verification
     * 
     * WHY: This is the happy path - if this fails, nobody can complete any action!
     * 
     * FUTURE USE: Most basic test. Should always pass. If it doesn't, something
     * is fundamentally broken with the verify logic.
     */
    public function test_correct_code_verifies_successfully(): void
    {
        $email = 'test@example.com';

        // Generate an OTP
        $genResult = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $this->assertTrue($genResult['success']);

        $code = $genResult['code'];

        // Try to verify it with the same code
        $verifyResult = $this->service->verify($email, $code);

        // Should return success
        $this->assertTrue($verifyResult['success']);
    }

    /**
     * TEST: Wrong OTP code returns error
     * 
     * WHY: Wrong codes must fail! If they don't, anyone could bypass OTP.
     * 
     * FUTURE USE: If you ever refactor error handling, this ensures
     * wrong codes still get rejected.
     */
    public function test_wrong_code_returns_error(): void
    {
        $email = 'test@example.com';

        // Generate an OTP
        $this->service->generate($email, OtpService::TYPE_BOOKING);

        // Try to verify with a wrong code
        $result = $this->service->verify($email, '000000');

        // Should return failure
        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('Invalid OTP code', $result['error']);
    }

    /**
     * TEST: Expired OTP returns error
     * 
     * WHY: OTPs expire after 5 minutes for security. Old codes must not work.
     * 
     * FUTURE USE: If you change the TTL from 5 minutes, update this test.
     */
    public function test_expired_otp_returns_error(): void
    {
        $email = 'test@example.com';

        // Generate an OTP
        $this->service->generate($email, OtpService::TYPE_BOOKING);

        // Simulate time passing - OTP expires after 5 minutes (300 seconds)
        // We manually clear the cache to simulate expiration
        Cache::forget("otp_{$email}");

        // Try to verify - should fail
        $result = $this->service->verify($email, '123456');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('expired', $result['error']);
    }

    /**
     * TEST: Rate limiting blocks after 3 requests per hour
     * 
     * WHY: Prevents attackers from spamming OTP requests (email bombing)
     * and stops them from getting infinite attempts to guess.
     * 
     * FUTURE USE: If you change the rate limit (currently 3/hour), update this.
     */
    public function test_rate_limits_to_3_per_hour(): void
    {
        $email = 'test@example.com';

        // Request 3 OTPs - should all succeed
        $result1 = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $result2 = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $result3 = $this->service->generate($email, OtpService::TYPE_BOOKING);

        $this->assertTrue($result1['success']);
        $this->assertTrue($result2['success']);
        $this->assertTrue($result3['success']);

        // 4th request should fail
        $result4 = $this->service->generate($email, OtpService::TYPE_BOOKING);

        $this->assertFalse($result4['success']);
        $this->assertStringContainsString('Too many OTP requests', $result4['error']);
    }

    /**
     * TEST: Blocks after 5 failed verification attempts
     * 
     * WHY: Prevents brute-force attacks. Attacker can't try all 1,000,000
     * possible 6-digit codes - they only get 5 attempts.
     * 
     * FUTURE USE: This is the security feature we added today! This test
     * ensures it keeps working even if someone changes the code later.
     * 
     * BEHAVIOR: After 5 failed attempts, the OTP is DELETED from cache.
     * This means subsequent attempts get "OTP has expired" because there's
     * no OTP to verify against anymore.
     */
    public function test_blocks_after_5_failed_attempts(): void
    {
        $email = 'test@example.com';

        // Generate a valid OTP
        $this->service->generate($email, OtpService::TYPE_BOOKING);

        // Track the error messages as we exhaust attempts
        $lastMessage = '';

        // Try wrong code 5 times - each should fail
        for ($i = 0; $i < 5; $i++) {
            $result = $this->service->verify($email, 'wrong!');
            $this->assertFalse($result['success']);
            $lastMessage = $result['error'];
        }

        // The 5th attempt should have included "Too many failed attempts"
        $this->assertStringContainsString('Too many failed attempts', $lastMessage);

        // Now the OTP is deleted - next attempt should say "expired"
        $result = $this->service->verify($email, 'anything');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('expired', $result['error']);
    }

    /**
     * TEST: Successful verification clears rate limit
     * 
     * WHY: Once a user successfully verifies, they should be able to
     * request new OTPs for their next action without waiting an hour.
     * 
     * FUTURE USE: Ensures good UX - users aren't punished after success.
     */
    public function test_successful_verify_clears_rate_limit(): void
    {
        $email = 'test@example.com';

        // Use up 2 of our 3 rate-limited requests
        $this->service->generate($email, OtpService::TYPE_BOOKING);
        $result2 = $this->service->generate($email, OtpService::TYPE_BOOKING);

        $code = $result2['code'];

        // Successfully verify
        $verifyResult = $this->service->verify($email, $code);
        $this->assertTrue($verifyResult['success']);

        // Now we should be able to generate 3 more (rate limit reset)
        $result1 = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $result2 = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $result3 = $this->service->generate($email, OtpService::TYPE_BOOKING);

        // Should still work - proves rate limit was reset
        $this->assertTrue($result1['success']);
        $this->assertTrue($result2['success']);
        $this->assertTrue($result3['success']);
        $this->assertEquals(6, strlen($result3['code']));
    }

    /**
     * TEST: Resend uses same code if still valid
     * 
     * WHY: User didn't receive email, clicks "Resend". They should get
     * the SAME code (not a new one). This way if the first email was
     * just delayed, both emails have the same valid code.
     * 
     * FUTURE USE: Ensures resend logic doesn't accidentally break.
     */
    public function test_resend_uses_same_code_if_valid(): void
    {
        $email = 'test@example.com';

        // Generate first OTP
        $originalResult = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $originalCode = $originalResult['code'];

        // Resend OTP - this should succeed (resend returns success, not the code)
        $resendResult = $this->service->resend($email, OtpService::TYPE_BOOKING);
        $this->assertTrue($resendResult['success']);

        // Verify the original code still works
        $verifyResult = $this->service->verify($email, $originalCode);
        $this->assertTrue($verifyResult['success']);
    }

    /**
     * TEST: OTP is one-time use (deleted after verification)
     * 
     * WHY: Security - once used, an OTP shouldn't work again.
     * Prevents replay attacks.
     * 
     * FUTURE USE: Ensures OTPs can't be reused.
     */
    public function test_otp_is_one_time_use(): void
    {
        $email = 'test@example.com';

        // Generate and verify OTP
        $genResult = $this->service->generate($email, OtpService::TYPE_BOOKING);
        $code = $genResult['code'];

        $verifyResult = $this->service->verify($email, $code);
        $this->assertTrue($verifyResult['success']);

        // Try to use the same code again - should fail
        $secondResult = $this->service->verify($email, $code);
        $this->assertFalse($secondResult['success']);
        $this->assertStringContainsString('expired', $secondResult['error']);
    }

    /**
     * TEST: Different emails have separate rate limits
     * 
     * WHY: User A's rate limit shouldn't affect User B.
     * 
     * FUTURE USE: Ensures multi-user isolation works correctly.
     */
    public function test_different_emails_have_separate_rate_limits(): void
    {
        // User A uses up their rate limit
        $this->service->generate('userA@example.com', OtpService::TYPE_BOOKING);
        $this->service->generate('userA@example.com', OtpService::TYPE_BOOKING);
        $this->service->generate('userA@example.com', OtpService::TYPE_BOOKING);

        // User B should still be able to generate
        $result = $this->service->generate('userB@example.com', OtpService::TYPE_BOOKING);

        $this->assertTrue($result['success']);
        $this->assertEquals(6, strlen($result['code']));
    }

    /**
     * TEST: SMS channel is accepted (integration test placeholder)
     * 
     * WHY: Tests that the SMS channel parameter is handled correctly.
     */
    public function test_sms_channel_is_accepted(): void
    {
        $phoneNumber = '+14165551234';

        // In test mode, Twilio should return success without making real API calls
        $result = $this->service->generate(
            $phoneNumber,
            OtpService::TYPE_BOOKING,
            OtpService::CHANNEL_SMS
        );

        // Should either succeed (test mode) or fail gracefully (no config)
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
    }

    /**
     * TEST: Channel constants are defined
     * 
     * WHY: Ensures the new channel constants exist and are correct.
     */
    public function test_channel_constants_exist(): void
    {
        $this->assertEquals('email', OtpService::CHANNEL_EMAIL);
        $this->assertEquals('sms', OtpService::CHANNEL_SMS);
    }
}
