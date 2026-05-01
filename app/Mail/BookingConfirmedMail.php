<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public ?Collection $groupBookings;
    public bool $isMultiDay;

    /**
     * Create a new message instance.
     */
    public function __construct(Booking $booking, ?Collection $groupBookings = null)
    {
        $this->booking = $booking;
        $this->groupBookings = $groupBookings;
        $this->isMultiDay = $groupBookings !== null && $groupBookings->count() > 1;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->isMultiDay
            ? "Booking Confirmed - {$this->groupBookings->count()}-Day Reservation"
            : "Booking Confirmed - {$this->booking->public_id}";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-confirmed',
            with: [
                'booking' => $this->booking,
                'facility' => $this->booking->facility,
                'site' => $this->booking->facility->site,
                'isMultiDay' => $this->isMultiDay,
                'groupBookings' => $this->groupBookings,
                'totalAmount' => $this->isMultiDay
                    ? $this->groupBookings->sum('total_amount')
                    : $this->booking->total_amount,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
