<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReplyToMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Question', replyTo: ['support@example.test']);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Reply to this email</p>');
    }
}
