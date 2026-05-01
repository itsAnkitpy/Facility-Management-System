<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Twilio Credentials
    |--------------------------------------------------------------------------
    |
    | Your Twilio Account SID and Auth Token from the Twilio Console.
    | These are used to authenticate API requests.
    |
    */
    'account_sid' => env('TWILIO_ACCOUNT_SID'),
    'auth_token' => env('TWILIO_AUTH_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Twilio Verify Service
    |--------------------------------------------------------------------------
    |
    | The Service SID for your Twilio Verify service.
    | Create this in Twilio Console: Verify > Services > Create new
    |
    */
    'verify_service_sid' => env('TWILIO_VERIFY_SERVICE_SID'),

    /*
    |--------------------------------------------------------------------------
    | From Number
    |--------------------------------------------------------------------------
    |
    | Your Twilio phone number for sending SMS (if not using Verify API).
    | Format: E.164 (e.g., +14155551234)
    |
    */
    'from_number' => env('TWILIO_FROM_NUMBER'),

    /*
    |--------------------------------------------------------------------------
    | Test Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, no real SMS is sent. Instead:
    | - OTP sends are logged but not actually sent
    | - Magic code "123456" is accepted for verification
    |
    | Enable this for local development to avoid charges.
    |
    */
    'test_mode' => env('TWILIO_TEST_MODE', false),
];
