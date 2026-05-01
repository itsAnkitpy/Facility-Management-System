<?php

namespace App\Mail;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ShareQuotesWithUserMail extends Mailable
{
    use Queueable, SerializesModels;

    public Issue $issue;
    public string $reviewUrl;
    public $quotes;

    /**
     * Create a new message instance.
     */
    public function __construct(Issue $issue)
    {
        $this->issue = $issue;
        $this->quotes = $issue->quotes()->where('status', 'submitted')->with('vendor')->get();
        $this->reviewUrl = route('kiosk.issue.review-quotes', ['token' => $issue->user_review_token]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Review Quotes for Your Request: ' . $this->issue->public_id,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.share-quotes-with-user',
        );
    }
}
