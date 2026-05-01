<?php

namespace App\Mail;

use App\Models\VendorQuote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VendorQuoteAcceptedMail extends Mailable
{
    use Queueable, SerializesModels;

    public VendorQuote $quote;

    /**
     * Create a new message instance.
     */
    public function __construct(VendorQuote $quote)
    {
        $this->quote = $quote;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🎉 Your Quote Has Been Accepted: ' . $this->quote->issue->public_id,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-quote-accepted',
        );
    }
}
