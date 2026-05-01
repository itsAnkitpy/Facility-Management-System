<?php

namespace App\Livewire\Kiosk;

use App\Models\Issue;
use App\Services\OtpService;
use Livewire\Component;

class UserReviewQuotes extends Component
{
    public $token;
    public $issue;
    public $quotes;

    // OTP
    public $otpSent = false;
    public $otpVerified = false;
    public $otpCode = '';
    public $showChannelSelection = true;  // Show channel picker first

    // SMS OTP support
    public string $otpChannel = 'email';  // 'email' or 'sms'
    public bool $showEmailFallback = false;
    public string $smsError = '';

    // UI state
    public $errorMessage = '';
    public $successMessage = '';
    public $completed = false;

    public function mount($token)
    {
        $this->token = $token;

        // Find issue by user_review_token
        $this->issue = Issue::where('user_review_token', $token)
            ->with(['category', 'quotes.vendor'])
            ->first();

        if (!$this->issue) {
            \Log::warning('UserReviewQuotes: Invalid token', ['token' => $token]);
            abort(404, 'Quote review not found');
        }

        // Only show submitted quotes
        $this->quotes = $this->issue->quotes()
            ->where('status', 'submitted')
            ->with('vendor')
            ->get();

        \Log::info('UserReviewQuotes loaded', [
            'issue' => $this->issue->public_id,
            'quote_count' => $this->quotes->count(),
        ]);
    }

    /**
     * User selected channel, now send OTP.
     */
    public function confirmChannelAndSendOtp()
    {
        $this->showChannelSelection = false;
        $this->sendOtp();
    }

    public function sendOtp()
    {
        try {
            $otpService = app(OtpService::class);

            if ($this->otpChannel === 'sms') {
                // Validate phone exists on issue
                if (empty($this->issue->phone)) {
                    $this->smsError = 'No phone number on file for this issue.';
                    $this->showEmailFallback = true;
                    $this->showChannelSelection = true;
                    return;
                }

                \Log::info('UserReviewQuotes: Sending SMS OTP', [
                    'phone' => substr($this->issue->phone, 0, -4) . '****',
                ]);

                $otpService->generate(
                    $this->issue->phone,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_SMS
                );

                \Log::info('UserReviewQuotes: SMS OTP sent successfully');
            } else {
                \Log::info('UserReviewQuotes: Sending email OTP', [
                    'email' => $this->issue->email,
                ]);

                $otpService->generate(
                    $this->issue->email,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_EMAIL
                );

                \Log::info('UserReviewQuotes: Email OTP sent successfully');
            }

            $this->otpSent = true;
            $this->smsError = '';
            $this->showEmailFallback = false;
            $this->errorMessage = '';
        } catch (\Exception $e) {
            \Log::error('UserReviewQuotes: OTP send failed', [
                'channel' => $this->otpChannel,
                'error' => $e->getMessage(),
            ]);

            if ($this->otpChannel === 'sms') {
                $this->smsError = $e->getMessage();
                $this->showEmailFallback = true;
                $this->showChannelSelection = true;
            } else {
                $this->errorMessage = $e->getMessage();
            }
        }
    }

    public function resendOtp()
    {
        try {
            $otpService = app(OtpService::class);
            $recipient = $this->otpChannel === 'sms' ? $this->issue->phone : $this->issue->email;
            $otpService->resend($recipient, OtpService::TYPE_ISSUE, $this->otpChannel);
            $this->errorMessage = '';

            $destination = $this->otpChannel === 'sms' ? 'phone' : 'email';
            session()->flash('otpResent', "Code resent to your {$destination}.");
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
            $recipient = $this->otpChannel === 'sms' ? $this->issue->phone : $this->issue->email;
            $otpService->verify($recipient, $this->otpCode, $this->otpChannel);
            $this->otpVerified = true;
            $this->errorMessage = '';

            \Log::info('UserReviewQuotes OTP verified', [
                'channel' => $this->otpChannel,
                'issue' => $this->issue->public_id,
            ]);
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * Switch from SMS to Email channel (fallback).
     */
    public function switchToEmail()
    {
        $this->otpChannel = 'email';
        $this->otpSent = false;
        $this->otpCode = '';
        $this->showEmailFallback = false;
        $this->smsError = '';
        $this->errorMessage = '';
        $this->showChannelSelection = true;
    }

    public function acceptQuote($quoteId)
    {
        if (!$this->otpVerified) {
            $this->errorMessage = 'Please verify your identity first.';
            return;
        }

        try {
            $quote = $this->issue->quotes()->find($quoteId);

            if (!$quote) {
                $this->errorMessage = 'Quote not found.';
                return;
            }

            // Accept this quote
            $quote->accept();

            // Assign vendor to issue
            $this->issue->assignToVendor($quote->vendor);

            $this->successMessage = 'You have selected ' . $quote->vendor->name . ' for this job.';
            $this->completed = true;

            \Log::info('UserReviewQuotes: Quote accepted', [
                'issue' => $this->issue->public_id,
                'quote_id' => $quote->id,
                'vendor' => $quote->vendor->name,
            ]);

            // TODO: Send notification emails

        } catch (\Exception $e) {
            $this->errorMessage = 'Failed to accept quote. Please try again.';
            \Log::error('UserReviewQuotes accept failed', ['error' => $e->getMessage()]);
        }
    }

    public function markResolvedExternally()
    {
        if (!$this->otpVerified) {
            $this->errorMessage = 'Please verify your identity first.';
            return;
        }

        try {
            $this->issue->update([
                'status' => Issue::STATUS_RESOLVED,
                'resolution_notes' => 'Resolved externally by user',
                'resolved_at' => now(),
            ]);

            $this->successMessage = 'Issue marked as resolved externally.';
            $this->completed = true;

            \Log::info('UserReviewQuotes: Marked resolved externally', [
                'issue' => $this->issue->public_id,
            ]);

        } catch (\Exception $e) {
            $this->errorMessage = 'Failed to update issue. Please try again.';
        }
    }

    public function render()
    {
        return view('livewire.kiosk.user-review-quotes')
            ->layout('layouts.kiosk', ['showBack' => false, 'title' => 'Review Quotes']);
    }
}
