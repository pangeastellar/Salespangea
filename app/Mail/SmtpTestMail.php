<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SmtpTestMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'SalesPangea test email');
    }

    public function content(): Content
    {
        return new Content(htmlString: 'This is a SalesPangea SMTP test. If you received this, email is configured.');
    }
}
