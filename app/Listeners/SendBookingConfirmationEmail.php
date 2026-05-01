<?php

namespace App\Listeners;

use App\Events\BookingConfirmed;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendBookingConfirmationEmail implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(BookingConfirmed $event): void
    {
        $booking = $event->booking;

        // For multi-day bookings, only send email for the first day (day_number = 1)
        // This prevents duplicate emails for each day in the group
        if ($booking->is_part_of_group && $booking->day_number !== 1) {
            \Log::info('Skipping email for non-primary day in group', [
                'booking_id' => $booking->id,
                'day_number' => $booking->day_number,
                'group_id' => $booking->booking_group_id,
            ]);
            return;
        }

        // Get all bookings in the group for multi-day (or just this booking for single)
        $groupBookings = null;
        if ($booking->is_part_of_group && $booking->booking_group_id) {
            $groupBookings = Booking::where('booking_group_id', $booking->booking_group_id)
                ->orderBy('day_number')
                ->get();
        }

        // Send confirmation email to guest
        Mail::to($booking->guest_email)
            ->send(new BookingConfirmedMail($booking, $groupBookings));

        \Log::info('Booking confirmation email sent', [
            'booking_id' => $booking->id,
            'is_multi_day' => $booking->is_part_of_group,
            'total_days' => $groupBookings ? $groupBookings->count() : 1,
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(BookingConfirmed $event, \Throwable $exception): void
    {
        // Log the failure
        \Log::error('Failed to send booking confirmation email', [
            'booking_id' => $event->booking->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
