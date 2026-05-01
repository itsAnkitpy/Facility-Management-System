<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Issue;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TrackIssue extends Component
{
    use DetectsBookingContext;

    // Context awareness
    #[Locked]
    public bool $isDashboard = false;

    // Kiosk mode - search by request ID
    public $requestId = '';
    public $issue = null;
    public $errorMessage = '';
    public $searched = false;

    // Dashboard mode - list user's issues
    public $userIssues = null;
    public ?Issue $selectedIssue = null;

    // Escalation flow
    public $showEscalateWarning = false;
    public $showOtpVerification = false;
    public $showChannelSelection = false;
    public $otpCode = '';
    public $otpSent = false;
    public $otpError = '';

    // SMS OTP support
    public string $otpChannel = 'email';
    public bool $showEmailFallback = false;
    public string $smsError = '';

    protected OtpService $otpService;

    public function boot(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function mount(string $context = 'kiosk')
    {
        $this->isDashboard = $this->resolveContext($context);

        if ($this->isDashboard) {
            $this->loadUserIssues();
        }
    }

    // ==========================================
    // AUTHORIZATION: Context-aware active issue
    // ==========================================

    /**
     * Get the active issue for the current context.
     * Dashboard: ONLY returns $selectedIssue (ownership-scoped on select).
     * Kiosk: returns $issue (loaded via public_id search — no ownership).
     *
     * Returns null if no issue is active, which callers MUST handle.
     */
    private function getActiveIssue(): ?Issue
    {
        if ($this->isDashboard) {
            return $this->selectedIssue;
        }

        return $this->issue;
    }

    // ==========================================
    // DASHBOARD MODE: List + Detail
    // ==========================================

    private function loadUserIssues()
    {
        $this->userIssues = Issue::ownedByUser(Auth::user())
            ->with('category')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function selectIssue($issueId)
    {
        $this->resetEscalation();

        // Ownership-scoped lookup
        $this->selectedIssue = Issue::where('id', $issueId)
            ->ownedByUser(Auth::user())
            ->with(['category', 'resolvedByUser'])
            ->first();

        if (!$this->selectedIssue) {
            \Log::warning('TrackIssue: Ownership violation in selectIssue', [
                'user_id' => Auth::id(),
                'attempted_issue_id' => $issueId,
            ]);
        }
    }

    public function backToList()
    {
        $this->selectedIssue = null;
        $this->resetEscalation();
        $this->loadUserIssues(); // Refresh list
    }

    // ==========================================
    // KIOSK MODE: Search by Request ID
    // ==========================================

    public function search()
    {
        // Hard-block in dashboard — kiosk-only action
        if ($this->isDashboard) {
            \Log::warning('TrackIssue: Blocked search() in dashboard context', [
                'user_id' => Auth::id(),
            ]);
            return;
        }

        $this->validate([
            'requestId' => 'required|min:3',
        ]);

        $this->errorMessage = '';
        $this->searched = true;
        $this->resetEscalation();

        // Normalize the request ID
        $searchId = strtoupper(trim($this->requestId));

        // Add prefix if not present
        if (!str_starts_with($searchId, 'REQ-')) {
            $searchId = 'REQ-' . $searchId;
        }

        $this->issue = Issue::with(['category', 'resolvedByUser'])
            ->where('public_id', $searchId)
            ->first();

        if (!$this->issue) {
            $this->errorMessage = 'No request found with ID: ' . $searchId;
            \Log::info('TrackIssue: Not found', ['search' => $searchId]);
        } else {
            \Log::info('TrackIssue: Found', ['public_id' => $this->issue->public_id]);
        }
    }

    public function clear()
    {
        // Hard-block in dashboard — kiosk-only action
        if ($this->isDashboard) {
            return;
        }

        $this->reset(['requestId', 'issue', 'errorMessage', 'searched']);
        $this->resetEscalation();
    }

    // ==========================================
    // ESCALATION FLOW
    // ==========================================

    public function resetEscalation()
    {
        $this->showEscalateWarning = false;
        $this->showOtpVerification = false;
        $this->showChannelSelection = false;
        $this->otpCode = '';
        $this->otpSent = false;
        $this->otpError = '';
        $this->otpChannel = 'email';
        $this->smsError = '';
        $this->showEmailFallback = false;
    }

    public function initiateEscalation()
    {
        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        $this->showEscalateWarning = true;
    }

    public function cancelEscalation()
    {
        $this->resetEscalation();
    }

    /**
     * Proceed with escalation after warning.
     * Inside-unit: show OTP channel selection (both kiosk and dashboard).
     * Outside-unit: escalate directly (no OTP needed).
     */
    public function proceedWithEscalation()
    {
        $this->showEscalateWarning = false;

        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        // Inside unit → OTP required (both contexts)
        if ($activeIssue->type === Issue::TYPE_INSIDE) {
            $this->showChannelSelection = true;
        } else {
            // Outside unit → escalate directly
            $this->completeEscalation();
        }
    }

    public function confirmChannelAndSendOtp()
    {
        $this->showChannelSelection = false;
        $this->showOtpVerification = true;
        $this->sendOtp();
    }

    public function sendOtp()
    {
        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        try {
            if ($this->otpChannel === 'sms') {
                if (empty($activeIssue->phone)) {
                    $this->smsError = 'No phone number on file for this issue.';
                    $this->showEmailFallback = true;
                    return;
                }

                \Log::info('TrackIssue: Sending SMS OTP for escalation', [
                    'phone' => substr($activeIssue->phone, 0, -4) . '****',
                ]);

                $this->otpService->generate(
                    $activeIssue->phone,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_SMS
                );

                \Log::info('TrackIssue: SMS OTP sent successfully');
            } else {
                \Log::info('TrackIssue: Sending email OTP for escalation', [
                    'email' => $activeIssue->email,
                ]);

                $this->otpService->generate(
                    $activeIssue->email,
                    OtpService::TYPE_ISSUE,
                    OtpService::CHANNEL_EMAIL
                );

                \Log::info('TrackIssue: Email OTP sent successfully');
            }

            $this->otpSent = true;
            $this->smsError = '';
            $this->showEmailFallback = false;
            $this->otpError = '';
        } catch (\Exception $e) {
            \Log::error('TrackIssue: OTP send failed', [
                'channel' => $this->otpChannel,
                'error' => $e->getMessage(),
            ]);

            if ($this->otpChannel === 'sms') {
                $this->smsError = $e->getMessage();
                $this->showEmailFallback = true;
            } else {
                $this->otpError = 'Failed to send OTP. Please try again.';
            }
        }
    }

    public function resendOtp()
    {
        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        try {
            $recipient = $this->otpChannel === 'sms' ? $activeIssue->phone : $activeIssue->email;
            $this->otpService->resend($recipient, OtpService::TYPE_ISSUE, $this->otpChannel);
            $this->otpError = '';

            $destination = $this->otpChannel === 'sms' ? 'phone' : 'email';
            session()->flash('otpResent', "Code resent to your {$destination}.");
        } catch (\Exception $e) {
            $this->otpError = $e->getMessage();
        }
    }

    public function verifyOtpAndEscalate()
    {
        $this->validate([
            'otpCode' => 'required|digits:6',
        ]);

        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        try {
            $recipient = $this->otpChannel === 'sms' ? $activeIssue->phone : $activeIssue->email;
            $this->otpService->verify($recipient, $this->otpCode, $this->otpChannel);

            \Log::info('TrackIssue: OTP verified for escalation', [
                'channel' => $this->otpChannel,
                'issue_id' => $activeIssue->public_id,
            ]);

            $this->completeEscalation();
        } catch (\Exception $e) {
            $this->otpError = $e->getMessage();
        }
    }

    public function switchToEmail()
    {
        $this->otpChannel = 'email';
        $this->otpSent = false;
        $this->otpCode = '';
        $this->showEmailFallback = false;
        $this->smsError = '';
        $this->otpError = '';
        $this->showOtpVerification = false;
        $this->showChannelSelection = true;
    }

    protected function completeEscalation()
    {
        $activeIssue = $this->getActiveIssue();
        if (!$activeIssue) {
            return;
        }

        // Dashboard: ownership re-check before mutating data
        if ($this->isDashboard) {
            $verified = Issue::where('id', $activeIssue->id)
                ->ownedByUser(Auth::user())
                ->exists();

            if (!$verified) {
                \Log::warning('TrackIssue: Ownership violation in completeEscalation', [
                    'user_id' => Auth::id(),
                    'attempted_issue_id' => $activeIssue->id,
                ]);
                $this->resetEscalation();
                return;
            }
        }

        $activeIssue->update([
            'status' => Issue::STATUS_ESCALATED,
            'escalated_at' => now(),
        ]);

        // Refresh issue data
        $freshIssue = $activeIssue->fresh(['category', 'resolvedByUser']);

        if ($this->isDashboard) {
            $this->selectedIssue = $freshIssue;
        } else {
            $this->issue = $freshIssue;
        }

        $this->resetEscalation();

        \Log::info('TrackIssue: Issue escalated by user', [
            'issue_id' => $activeIssue->public_id,
            'context' => $this->isDashboard ? 'dashboard' : 'kiosk',
        ]);

        session()->flash('escalation_success', 'Your issue has been escalated to management.');
    }

    /**
     * Check if escalation is available for the active issue.
     */
    public function canEscalate(): bool
    {
        $activeIssue = $this->getActiveIssue();

        if (!$activeIssue) {
            return false;
        }

        return $activeIssue->sla_breached
            && !in_array($activeIssue->status, [
                Issue::STATUS_ESCALATED,
                Issue::STATUS_RESOLVED,
                Issue::STATUS_CLOSED,
            ]);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    public function reportNew()
    {
        if ($this->isDashboard) {
            return redirect()->route('user.issues.report');
        }
        return redirect()->route('kiosk.issue.report');
    }

    public function render()
    {
        return view('livewire.kiosk.track-issue')
            ->layout($this->getContextLayout(), ['showBack' => true, 'title' => 'My Requests']);
    }
}
