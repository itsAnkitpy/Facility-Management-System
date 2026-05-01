<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantAdminWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $tenantName;
    public string $loginUrl;
    public string $adminEmail;
    public string $tempPassword;
    public string $roleName;

    public function __construct(
        string $tenantName,
        string $loginUrl,
        string $adminEmail,
        string $tempPassword,
        string $roleName
    ) {
        $this->tenantName = $tenantName;
        $this->loginUrl = $loginUrl;
        $this->adminEmail = $adminEmail;
        $this->tempPassword = $tempPassword;
        $this->roleName = $roleName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to {$this->tenantName} - Your Admin Portal Access",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant-admin-welcome',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
