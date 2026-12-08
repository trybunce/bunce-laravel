<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;

class MailMessages
{
    /**
     * Wraps the email like the mailer does after it is sent.
     */
    public static function sent(Email $email): SentMessage
    {
        return new SentMessage($email, Envelope::create($email));
    }
}
