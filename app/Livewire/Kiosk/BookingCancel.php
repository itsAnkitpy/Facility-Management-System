<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Booking;
use App\Services\OtpService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Locked;

class BookingCancel extends Component
{
    use DetectsBookingContext;
    // Booking data
    public ?Booking $booking = null;
    public $groupBookings = null;
    public bool $isMultiDay = false;
    #[Locked]
    public bool $isDashboard = false;

    // Cancellation selection (for multi-day)
    public string $cancelType = 'all'; // 'all' or 'partial'
    public array $selectedDays = []; // IDs of bookings to cancel

    // OTP verification
    public string $otpCode = '';
    public bool $otpSent = false;
    public bool $otpVerified = false;
    public string $maskedEmail = '';
    public string $otpChannel = 'email'; // 'email' or 'sms'
    public string $phoneNumber = '';
    public string $smsError = '';
    public bool $showEmailFallback = false;

    // UI state
    public string $step = 'select'; // 'select', 'verify', 'confirm', 'success'
    public string $error = '';
    public string $successMessage = '';
    public float $refundAmount = 0;

    // Constants
    public const CANCELLATION_WINDOW_HOURS = 24;

    public function mount($publicId, string $context = 'kiosk')
    {
        $this->isDashboard = $this->resolveContext($context);

        // F3: Ownership-scoped booking lookup in dashboard context
        $query = Booking::where('public_id', strtoupper($publicId));
        if ($this->isDashboard) {
            $query->ownedByUser(Auth::user());
        }
        $this->booking = $query->first();

        if (!$this->booking) {
            if ($this->isDashboard) {
                \Log::warning('F3: Booking ownership violation in BookingCancel', [
                    'user_id' => Auth::id(),
                    'attempted_public_id' => $publicId,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.my-bookings')
                    ->with('error', 'Booking not found.');
            }
            \Log::warning('BookingCancel: Booking not found', ['publicId' => $publicId]);
            $this->step = 'error';
            $this->error = 'Booking not found. Please check the booking ID and try again.';
            return;
        }

        // Check if booking can be cancelled
        if (!$this->canCancelBooking($this->booking)) {
            \Log::warning('BookingCancel: Booking not cancellable', [
                'publicId' => $publicId,
                'status' => $this->booking->status,
                'start' => $this->booking->start_datetime,
            ]);

            $this->step = 'error';
            $this->error = $this->getCannotCancelReason($this->booking);
            return;
        }


        // Check for multi-day booking group
        if ($this->booking->is_part_of_group && $this->booking->booking_group_id) {
            $this->isMultiDay = true;
            // F3: Group fetch scoped in dashboard context
            $groupQuery = Booking::where('booking_group_id', $this->booking->booking_group_id)
                ->orderBy('day_number');
            if ($this->isDashboard) {
                $groupQuery->ownedByUser(Auth::user());
            }
            $this->groupBookings = $groupQuery->get();

            // Set primary booking to first day
            $this->booking = $this->groupBookings->first();

            // Pre-select all days for cancellation
            $this->selectedDays = $this->groupBookings
                ->filter(fn($b) => $this->canCancelBooking($b))
                ->pluck('id')
                ->toArray();

            \Log::info('BookingCancel: Multi-day booking loaded', [
                'groupId' => $this->booking->booking_group_id,
                'totalDays' => $this->groupBookings->count(),
                'cancellableDays' => count($this->selectedDays),
            ]);
        }

        // Mask email for display
        $this->maskedEmail = $this->maskEmail($this->booking->guest_email);

        // Pre-fill phone number if stored in booking
        if (!empty($this->booking->guest_phone)) {
            $this->phoneNumber = $this->booking->guest_phone;
        }

        // Calculate initial refund amount
        $this->calculateRefundAmount();
    }

    /**
     * Check if a booking can be cancelled (confirmed + 24h before start).
     */
    public function canCancelBooking(Booking $booking): bool
    {
        // Must be confirmed
        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            return false;
        }

        // Must be at least 24 hours before start
        $cancellationDeadline = $booking->start_datetime->subHours(self::CANCELLATION_WINDOW_HOURS);

        return Carbon::now()->isBefore($cancellationDeadline);
    }

    /**
     * Get the reason why a booking cannot be cancelled.
     */
    private function getCannotCancelReason(Booking $booking): string
    {
        if ($booking->status === Booking::STATUS_CANCELLED) {
            return 'This booking has already been cancelled.';
        }

        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            return 'Only confirmed bookings can be cancelled.';
        }

        // Check 24-hour window
        $startTime = $booking->start_datetime;
        if ($startTime->isPast()) {
            return 'This booking has already started or passed.';
        }

        $hoursUntilStart = (int) Carbon::now()->diffInHours($startTime, false);
        if ($hoursUntilStart <= 0) {
            return 'This booking has already started.';
        }

        if ($hoursUntilStart < self::CANCELLATION_WINDOW_HOURS) {
            return "Cancellations must be made at least " . self::CANCELLATION_WINDOW_HOURS . " hours before the booking. Your booking starts in approximately {$hoursUntilStart} hours.";
        }

        return 'This booking cannot be cancelled at this time.';
    }


    /**
     * Get hours until cancellation deadline for a booking.
     */
    public function getHoursUntilDeadline(Booking $booking): float
    {
        $deadline = $booking->start_datetime->subHours(self::CANCELLATION_WINDOW_HOURS);
        return max(0, Carbon::now()->diffInHours($deadline, false));
    }

    /**
     * Calculate total refund amount based on selected bookings.
     */
    public function calculateRefundAmount(): void
    {
        if ($this->isMultiDay) {
            $this->refundAmount = $this->groupBookings
                ->whereIn('id', $this->selectedDays)
                ->sum('total_amount');
        } else {
            $this->refundAmount = $this->booking->total_amount;
        }
    }

    /**
     * Toggle a day selection for partial cancellation.
     */
    public function toggleDay(int $bookingId): void
    {
        if (in_array($bookingId, $this->selectedDays)) {
            $this->selectedDays = array_values(array_diff($this->selectedDays, [$bookingId]));
        } else {
            $this->selectedDays[] = $bookingId;
        }

        $this->calculateRefundAmount();
    }

    /**
     * Select all cancellable days.
     */
    public function selectAllDays(): void
    {
        $this->cancelType = 'all';
        $this->selectedDays = $this->groupBookings
            ->filter(fn($b) => $this->canCancelBooking($b))
            ->pluck('id')
            ->toArray();
        $this->calculateRefundAmount();
    }

    /**
     * Proceed to OTP verification step.
     */
    public function proceedToVerify(): void
    {
        $this->error = '';

        // Validate at least one day is selected
        if ($this->isMultiDay && empty($this->selectedDays)) {
            $this->error = 'Please select at least one day to cancel.';
            return;
        }

        // Move to verify step - let user choose channel before sending
        $this->step = 'verify';
        // Note: OTP is NOT auto-sent - user chooses Email or SMS first, then clicks "Send Verification Code"
    }

    /**
     * Send OTP to guest via email or SMS.
     */
    public function sendOtp(): void
    {
        try {
            $otpService = app(OtpService::class);

            // Determine recipient based on channel
            $recipient = $this->otpChannel === 'sms'
                ? $this->phoneNumber
                : $this->booking->guest_email;

            // Validate phone if SMS channel
            if ($this->otpChannel === 'sms' && !preg_match('/^\+[1-9]\d{6,14}$/', $this->phoneNumber)) {
                $this->smsError = 'Please enter a valid phone number with country code (e.g., +1 416 555 1234)';
                return;
            }

            $result = $otpService->generate(
                $recipient,
                OtpService::TYPE_CANCELLATION,
                $this->otpChannel,
                $this->booking->public_id
            );

            if ($result['success']) {
                $this->otpSent = true;
                $this->smsError = '';
                $this->showEmailFallback = false;

                \Log::info('BookingCancel: OTP sent', [
                    'channel' => $this->otpChannel,
                    'recipient' => $this->otpChannel === 'sms'
                        ? substr($this->phoneNumber, 0, -4) . '****'
                        : $this->booking->guest_email,
                ]);
            } else {
                if ($this->otpChannel === 'sms') {
                    $this->smsError = $result['error'] ?? 'Failed to send SMS.';
                    $this->showEmailFallback = $result['suggestEmail'] ?? false;
                } else {
                    $this->error = $result['error'] ?? 'Failed to send email.';
                }

                \Log::warning('BookingCancel: OTP send failed', [
                    'channel' => $this->otpChannel,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            \Log::error('BookingCancel: OTP send failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Switch OTP channel.
     */
    public function switchChannel(string $channel): void
    {
        $this->otpChannel = $channel;
        $this->otpSent = false;
        $this->error = '';
        $this->smsError = '';
        $this->showEmailFallback = false;
        $this->otpCode = '';
    }

    /**
     * Switch to email verification (fallback from SMS).
     */
    public function switchToEmail(): void
    {
        $this->switchChannel('email');
        $this->sendOtp();
    }

    /**
     * Resend OTP.
     */
    public function resendOtp(): void
    {
        try {
            $otpService = app(OtpService::class);

            $recipient = $this->otpChannel === 'sms'
                ? $this->phoneNumber
                : $this->booking->guest_email;

            $result = $otpService->resend(
                $recipient,
                OtpService::TYPE_CANCELLATION,
                $this->otpChannel,
                $this->booking->public_id
            );

            if ($result['success']) {
                $this->error = '';
                $this->smsError = '';
                session()->flash('message', 'OTP resent successfully');

                \Log::info('BookingCancel: OTP resent', [
                    'channel' => $this->otpChannel,
                    'recipient' => $this->otpChannel === 'sms'
                        ? substr($this->phoneNumber, 0, -4) . '****'
                        : $this->booking->guest_email,
                ]);
            } else {
                if ($this->otpChannel === 'sms') {
                    $this->smsError = $result['error'] ?? 'Failed to resend SMS.';
                } else {
                    $this->error = $result['error'] ?? 'Failed to resend email.';
                }
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
        }
    }

    /**
     * Verify the OTP code.
     */
    public function verifyOtp(): void
    {
        $this->error = '';
        $this->smsError = '';

        if (strlen($this->otpCode) !== 6) {
            $this->error = 'Please enter a valid 6-digit code.';
            return;
        }

        try {
            $otpService = app(OtpService::class);

            $recipient = $this->otpChannel === 'sms'
                ? $this->phoneNumber
                : $this->booking->guest_email;

            $result = $otpService->verify($recipient, $this->otpCode, $this->otpChannel);

            if ($result['success']) {
                $this->otpVerified = true;
                $this->step = 'confirm';

                \Log::info('BookingCancel: OTP verified', [
                    'channel' => $this->otpChannel,
                    'email' => $this->booking->guest_email,
                ]);
            } else {
                $this->error = $result['error'] ?? 'Invalid OTP code.';
                $this->otpCode = '';

                \Log::warning('BookingCancel: OTP verification failed', [
                    'channel' => $this->otpChannel,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            \Log::warning('BookingCancel: OTP verification failed', [
                'email' => $this->booking->guest_email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Execute the cancellation.
     */
    public function confirmCancellation(): void
    {
        if (!$this->otpVerified) {
            $this->error = 'Please verify your identity first.';
            return;
        }

        try {
            \DB::beginTransaction();

            $cancelledBookings = collect();

            if ($this->isMultiDay) {
                // Cancel selected days
                foreach ($this->groupBookings as $dayBooking) {
                    if (in_array($dayBooking->id, $this->selectedDays)) {
                        $this->cancelSingleBooking($dayBooking);
                        $cancelledBookings->push($dayBooking);
                    }
                }
            } else {
                // Cancel single booking
                $this->cancelSingleBooking($this->booking);
                $cancelledBookings->push($this->booking);
            }

            \DB::commit();

            $this->step = 'success';
            $this->successMessage = sprintf(
                'Successfully cancelled %d booking(s). Refund of $%.2f is pending admin review.',
                $cancelledBookings->count(),
                $this->refundAmount
            );

            \Log::info('BookingCancel: Cancellation complete', [
                'cancelled_count' => $cancelledBookings->count(),
                'refund_amount' => $this->refundAmount,
                'booking_ids' => $cancelledBookings->pluck('public_id'),
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            $this->error = 'Cancellation failed: ' . $e->getMessage();
            \Log::error('BookingCancel: Cancellation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Cancel a single booking and set refund status.
     */
    protected function cancelSingleBooking(Booking $booking): void
    {
        // Update booking status
        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'refund_status' => Booking::REFUND_STATUS_PENDING,
            'refund_amount' => $booking->total_amount,
            'cancelled_at' => now(),
        ]);

        // Fire event (will trigger email via listener)
        event(new \App\Events\BookingCancelled($booking));

        \Log::info('BookingCancel: Single booking cancelled', [
            'booking_id' => $booking->id,
            'public_id' => $booking->public_id,
            'refund_amount' => $booking->total_amount,
        ]);
    }

    /**
     * Mask email for privacy display.
     */
    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1] ?? '';

        $masked = substr($name, 0, 2) . str_repeat('*', max(0, strlen($name) - 4)) . substr($name, -2);

        return $masked . '@' . $domain;
    }

    /**
     * Go back to previous step.
     */
    public function goBack(): void
    {
        switch ($this->step) {
            case 'verify':
                $this->step = 'select';
                $this->otpCode = '';
                break;
            case 'confirm':
                $this->step = 'verify';
                break;
        }
    }

    /**
     * Return to bookings list.
     */
    public function goToTrack(): void
    {
        redirect()->route($this->isDashboard ? 'user.my-bookings' : 'kiosk.track');
    }

    /**
     * Return to home page.
     */
    public function goHome(): void
    {
        if ($this->isDashboard) {
            redirect()->route('user.my-bookings');
        } else {
            session()->forget(['kiosk_booking', 'kiosk_verified_email']);
            redirect()->route('kiosk.home');
        }
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.booking-cancel')
            ->layout($layout, ['showBack' => true]);
    }
}
