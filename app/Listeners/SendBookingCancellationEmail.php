<?php

namespace App\Listeners;

use App\Events\BookingCancelled;
use App\Mail\BookingCancelledMail;
use Illuminate\Support\Facades\Mail;

/**
 * Send cancellation email synchronously to avoid tenant serialization issues.
 * NOTE: Not using ShouldQueue because queued jobs lose tenant context
 * in multi-tenant setups with Spatie Multitenancy.
 */
class SendBookingCancellationEmail
{
    /**
     * Handle the event.
     */
    public function handle(BookingCancelled $event): void
    {
        $booking = $event->booking;

        \Log::info('SendBookingCancellationEmail: Sending email', [
            'booking_id' => $booking->id,
            'public_id' => $booking->public_id,
            'email' => $booking->guest_email,
        ]);

        try {
            // Send cancellation email synchronously to guest
            Mail::to($booking->guest_email)
                ->send(new BookingCancelledMail($booking));

            \Log::info('SendBookingCancellationEmail: Email sent successfully', [
                'public_id' => $booking->public_id,
            ]);
        } catch (\Exception $e) {
            \Log::error('SendBookingCancellationEmail: Failed to send email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
            // Don't rethrow - cancellation should succeed even if email fails
        }
    }
}
