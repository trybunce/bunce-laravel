<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Broadcasts;

use Bunce\Laravel\Enums\BroadcastChannel;

/**
 * The broadcast that produced a log entry.
 *
 * @phpstan-type BroadcastLogBroadcastArray array{id?: mixed, channel?: mixed, subject?: mixed, message_type?: mixed, created_at?: mixed}
 */
class BroadcastLogBroadcast
{
    /**
     * @param  BroadcastChannel|string  $channel  a channel this SDK does not know stays a string
     */
    public function __construct(
        public readonly string $id,
        public readonly BroadcastChannel|string $channel,
        public readonly ?string $subject,
        public readonly ?string $messageType,
        public readonly ?string $createdAt,
    ) {}

    /**
     * @param  BroadcastLogBroadcastArray  $data
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;
        $channel = $data['channel'] ?? null;
        $subject = $data['subject'] ?? null;
        $messageType = $data['message_type'] ?? null;
        $createdAt = $data['created_at'] ?? null;

        return new self(
            is_string($id) ? $id : '',
            is_string($channel) ? (BroadcastChannel::tryFrom($channel) ?? $channel) : '',
            is_string($subject) ? $subject : null,
            is_string($messageType) ? $messageType : null,
            is_string($createdAt) ? $createdAt : null,
        );
    }
}
