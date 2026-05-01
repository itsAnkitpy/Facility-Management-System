<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Registration $registration;
    public array $changes;
    public array $documentChanges;

    /**
     * Create a new message instance.
     *
     * @param Registration $registration  The updated registration
     * @param array        $changes       Field changes: [['field' => label, 'old' => val, 'new' => val], ...]
     * @param array        $documentChanges  List of replaced document names: ['Form K', 'Insurance Certificate']
     */
    public function __construct(Registration $registration, array $changes = [], array $documentChanges = [])
    {
        $this->registration = $registration;
        $this->changes = $changes;
        $this->documentChanges = $documentChanges;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Registration Updated — {$this->registration->public_id}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-updated',
            with: [
                'registration' => $this->registration,
                'changes' => $this->changes,
                'documentChanges' => $this->documentChanges,
                'site' => $this->registration->site,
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
