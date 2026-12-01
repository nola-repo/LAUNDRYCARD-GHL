<?php

namespace App\Mail;

use App\Models\AdminAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminAccessRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public AdminAccessRequest $accessRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your admin access request is in review');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-access.received');
    }
}
