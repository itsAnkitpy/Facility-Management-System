<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CancellationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otpCode;
    public string $bookingId;

    /**
     * Create a new message instance.
     */
    public function __construct(string $otpCode, string $bookingId = '')
    {
        $this->otpCode = $otpCode;
        $this->bookingId = $bookingId;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm Your Cancellation Request',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.cancellation-otp',
            with: [
                'otpCode' => $this->otpCode,
                'bookingId' => $this->bookingId,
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
