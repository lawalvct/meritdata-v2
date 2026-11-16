<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the school office about a new website enquiry. Reply-to is the enquirer when they gave an email.
 */
class EnquiryReceived extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->enquiry->type === 'admission' ? 'Admission enquiry' : 'Website message').': '.$this->enquiry->name,
            replyTo: $this->enquiry->email ? [$this->enquiry->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.enquiry');
    }
}
