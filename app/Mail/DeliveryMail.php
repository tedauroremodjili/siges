<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Plain notification e-mail (the text is already in the recipient's language). */
class DeliveryMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $mailSubject, public readonly string $text, public readonly ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.delivery');
    }
}
