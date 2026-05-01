<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class RefundApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public Collection $refundedBookings;
    public float $refundAmount;
    public string $refundId;

    /**
     * Create a new message instance.
     *
     * @param Booking $booking Primary booking (or first refunded booking)
     * @param Collection $refundedBookings All bookings that were refunded
     * @param float $refundAmount Total refund amount
     * @param string $refundId Stripe refund ID
     */
    public function __construct(
        Booking $booking,
        Collection $refundedBookings,
        float $refundAmount,
        string $refundId
    ) {
        $this->booking = $booking;
        $this->refundedBookings = $refundedBookings;
        $this->refundAmount = $refundAmount;
        $this->refundId = $refundId;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $bookingIds = $this->refundedBookings->pluck('public_id')->join(', ');

        return new Envelope(
            subject: "Refund Confirmed - {$bookingIds}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $timezone = $this->booking->facility->site->timezone ?? 'UTC';

        return new Content(
            view: 'emails.refund-approved',
            with: [
                'booking' => $this->booking,
                'refundedBookings' => $this->refundedBookings,
                'refundAmount' => $this->refundAmount,
                'refundId' => $this->refundId,
                'facility' => $this->booking->facility,
                'site' => $this->booking->facility->site,
                'timezone' => $timezone,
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
