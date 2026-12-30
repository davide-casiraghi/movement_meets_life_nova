<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Automatic answer to the contact form of iltuofisio.it, in the language of the page. */
class FisioContactAutoResponse extends Mailable
{
    public function __construct(public string $name) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: config('mail.admin'), subject: __('fisio.contact.mail_subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.fisio-contact-auto-response');
    }
}
