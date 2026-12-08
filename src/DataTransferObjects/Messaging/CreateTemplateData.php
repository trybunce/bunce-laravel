<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Messaging;

use Bunce\Laravel\Enums\TemplateChannel;

class CreateTemplateData
{
    public function __construct(
        public readonly string $subject,
        public readonly string $message,
        public readonly TemplateChannel|string $channel,
    ) {}

    /**
     * @return array{subject: string, message: string, channel: string}
     */
    public function toArray(): array
    {
        return [
            'subject' => $this->subject,
            'message' => $this->message,
            'channel' => $this->channel instanceof TemplateChannel ? $this->channel->value : $this->channel,
        ];
    }
}
