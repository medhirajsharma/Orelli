<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InquiryReceivedMail extends Mailable
{
    public function __construct(
        public Inquiry $inquiry,
        private string $fromAddress,
        private string $fromName,
    ) {}

    public function envelope(): Envelope
    {
        $who = $this->inquiry->type === 'corporate'
            ? ($this->inquiry->company ?: 'Corporate')
            : ($this->inquiry->name ?: 'Website visitor');
        $kind = $this->inquiry->type === 'corporate' ? 'Corporate quote request' : 'New website inquiry';

        $replyTo = filter_var($this->inquiry->email, FILTER_VALIDATE_EMAIL)
            ? [new Address((string) $this->inquiry->email, $who)]
            : [];

        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            replyTo: $replyTo,
            subject: "{$kind} {$this->inquiry->ticket_no} from {$who}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inquiry-received',
            with: [
                'inquiry' => $this->inquiry,
                'adminUrl' => route('admin.inquiries'),
            ],
        );
    }
}
