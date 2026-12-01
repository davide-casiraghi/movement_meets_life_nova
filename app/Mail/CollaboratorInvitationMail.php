<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Invitation of a collaborator to the practice panel. It holds no patient data,
 * only the link (valid GestionaleMember::INVITATION_DAYS days). Sent right away.
 */
class CollaboratorInvitationMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $inviter,
        public string $studio,
        public string $role,
        public string $url,
        public int $days,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Invito al gestionale '.($this->studio ?: 'dello studio'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.collaborator-invitation');
    }
}
