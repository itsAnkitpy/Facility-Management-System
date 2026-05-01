<?php

namespace App\Mail;

use App\Models\VendorQuote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VendorQuoteRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public VendorQuote $quote;
    public string $quoteUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(VendorQuote $quote)
    {
        $this->quote = $quote;
        $this->quoteUrl = route('vendor.quote', ['token' => $quote->token]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Quote Request: ' . $this->quote->issue->public_id,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-quote-request',
        );
    }
}
