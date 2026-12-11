<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SmtpTestMail extends Mailable
{
    public function __construct(
        private string $fromAddress,
        private string $fromName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            subject: 'Test email: website SMTP is working',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p style="font-family:Arial,sans-serif;font-size:14px;color:#11221A">'
                .'Your SMTP settings work. Contact and Corporate inquiries from the website will be emailed to this address.'
                .'</p>',
        );
    }
}
