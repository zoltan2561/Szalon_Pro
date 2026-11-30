<?php

namespace App\Mail;

use App\Models\Salon;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OwnerInvitation extends Mailable
{
    public function __construct(
        public Salon $salon,
        public string $salonUrl,
        public string $inviteUrl,
        public CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), 'SzalonPRO'),
            subject: __('notifications.invite_subject', ['salon' => $this->salon->name]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.owner-invite', text: 'emails.owner-invite-text');
    }
}
