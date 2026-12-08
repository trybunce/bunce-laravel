<?php

declare(strict_types=1);

namespace Bunce\Laravel\Mail;

use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use InvalidArgumentException;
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
     * @throws TransportException when the message is not an email, or has no From address, no To address, cc or bcc recipients,
     *                            attachments, no subject or no body
     */
    public function transform(SentMessage $message, string $messageType): array
    {
        $original = $message->getOriginalMessage();

        if (! $original instanceof Message) {
            throw new TransportException('The Bunce mailer can only send emails.');
        }

        $email = MessageConverter::toEmail($original);

        $from = $email->getFrom()[0] ?? null;

        if ($from === null) {
            throw new TransportException('The Bunce mailer needs a From address.');
        }

        if ($email->getTo() === []) {
            throw new TransportException('The Bunce mailer needs a To address.');
        }

        if ($email->getCc() !== []) {
            throw new TransportException('The Bunce mailer does not support cc recipients.');
        }

        if ($email->getBcc() !== []) {
            throw new TransportException('The Bunce mailer does not support bcc recipients.');
        }

        if ($email->getAttachments() !== []) {
            throw new TransportException('The Bunce mailer does not support attachments.');
        }

        $subject = $email->getSubject() ?? '';

        if (trim($subject) === '') {
            throw new TransportException('The Bunce mailer needs a subject.');
        }

        $html = $this->body($email->getHtmlBody());
        $text = $this->body($email->getTextBody());

        $payloads = [];

        foreach ($email->getTo() as $recipient) {
            try {
                $payloads[] = new SendEmailData(
                    senderEmail: $from->getAddress(),
                    senderName: $from->getName() !== '' ? $from->getName() : $from->getAddress(),
                    email: $recipient->getAddress(),
                    messageType: $messageType,
                    subject: $subject,
                    text: $text,
                    html: $html,
                );
            } catch (InvalidArgumentException) {
                throw new TransportException('The Bunce mailer needs an html or a text body.');
            }
        }

        return $payloads;
    }

    /**
     * @param  resource|string|null  $body
     */
    private function body(mixed $body): ?string
    {
        if (is_resource($body)) {
            rewind($body);
            $body = stream_get_contents($body);
        }

        return is_string($body) && $body !== '' ? $body : null;
    }
}
