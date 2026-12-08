<?php

declare(strict_types=1);

namespace Bunce\Laravel\Mail;

use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

/**
 * Turns a sent Symfony message into the payloads of the Bunce transactional email endpoint.
 */
class SentMessagePayloadTransformer
{
    /**
     * @return list<SendEmailData>
     *
     * @throws TransportException when the message is not an email
     */
    public function transform(SentMessage $message, string $messageType): array
    {
        $original = $message->getOriginalMessage();

        if (! $original instanceof Message) {
            throw new TransportException('The Bunce mailer can only send emails.');
        }

        $email = MessageConverter::toEmail($original);

        $from = $email->getFrom()[0];
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();

        $payloads = [];

        foreach ($email->getTo() as $recipient) {
            $payloads[] = new SendEmailData(
                senderEmail: $from->getAddress(),
                senderName: $from->getName() !== '' ? $from->getName() : $from->getAddress(),
                email: $recipient->getAddress(),
                messageType: $messageType,
                subject: (string) $email->getSubject(),
                text: is_string($text) ? $text : null,
                html: is_string($html) ? $html : null,
            );
        }

        return $payloads;
    }
}
