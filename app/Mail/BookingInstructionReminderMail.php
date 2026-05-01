<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class BookingInstructionReminderMail extends Mailable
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
            ? "Booking Reminder — Your {$this->groupBookings->count()}-Day Reservation Starts in About 12 Hours"
            : "Booking Reminder — {$this->booking->public_id} Starts in About 12 Hours";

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
            view: 'emails.booking-instruction-reminder',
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
        $attachments = [];

        $rulesPdfPath = resource_path('mail-attachments/booking-instructions-sample.pdf');
        if (file_exists($rulesPdfPath)) {
            $attachments[] = Attachment::fromPath($rulesPdfPath)
                ->as('Booking-Instructions.pdf')
                ->withMime('application/pdf');
        }

        $checkinGuidePdfPath = resource_path('mail-attachments/booking-checkin-photo-guide.pdf');
        if (file_exists($checkinGuidePdfPath)) {
            $attachments[] = Attachment::fromPath($checkinGuidePdfPath)
                ->as('Booking-Checkin-Photo-Guide.pdf')
                ->withMime('application/pdf');
        }

        return $attachments;
    }
}
