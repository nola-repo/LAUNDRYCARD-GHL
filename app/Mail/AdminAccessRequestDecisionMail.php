<?php

namespace App\Mail;

use App\Models\AdminAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminAccessRequestDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public AdminAccessRequest $accessRequest,
        public bool $approved,
        public bool $existingAccount,
        public ?string $setupUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->approved ? 'Your LaundryCard admin access was approved' : 'An update on your LaundryCard admin access request');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-access.decision');
    }
}
