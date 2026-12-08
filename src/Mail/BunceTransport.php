<?php

declare(strict_types=1);

namespace Bunce\Laravel\Mail;

use Bunce\Laravel\BunceConnector;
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
            $this->connector->sendEmail($payload);
        }
    }
}
