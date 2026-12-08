<?php

declare(strict_types=1);

namespace Bunce\Laravel\Mail;

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * A Laravel mail transport that sends each message through the Bunce transactional email endpoint.
 */
class BunceTransport extends AbstractTransport
{
    public function __construct(
        private readonly BunceConnector $connector,
        private readonly string $messageType = 'transactional',
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'bunce';
    }

    protected function doSend(SentMessage $message): void
    {
        $payloads = (new SentMessagePayloadTransformer)->transform($message, $this->messageType);

        foreach ($payloads as $payload) {
            try {
                $sent = $this->connector->sendEmail($payload);
            } catch (BunceException $exception) {
                // Not chained: the previous exceptions can hold the request, and the request holds the secret key.
                throw new TransportException($exception->getMessage(), $exception->getCode());
            }

            if (! $sent) {
                throw new TransportException('The Bunce API did not confirm that the email was sent.');
            }
        }
    }
}
