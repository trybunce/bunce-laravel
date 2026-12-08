<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Messaging;

use Bunce\Laravel\Enums\MessageChannel;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * A transactional message and its delivery counts.
 */
class Message
{
    public function __construct(
        public readonly string $id,
        public readonly MessageChannel|string|null $channel,
        public readonly ?string $subject,
        public readonly ?string $title,
        public readonly ?string $message,
        public readonly ?string $messageType,
        public readonly ?string $createdAt,
        public readonly int $totalSent,
        public readonly int $totalDelivered,
        public readonly int $totalFailed,
        public readonly int $totalComplained,
        public readonly int $totalBounced,
    ) {}

    /**
     * Other values that are missing or have the wrong type read as null (a count reads as 0).
     * A channel that is not a MessageChannel case stays a string.
     *
     * @param  array{id?: mixed, channel?: mixed, subject?: mixed, title?: mixed, message?: mixed, message_type?: mixed, created_at?: mixed, total_sent?: mixed, total_delivered?: mixed, total_failed?: mixed, total_complained?: mixed, total_bounced?: mixed}  $data
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API message has no id.');
        }

        $channel = $data['channel'] ?? null;

        return new self(
            $id,
            is_string($channel) ? (MessageChannel::tryFrom($channel) ?? $channel) : null,
            is_string($data['subject'] ?? null) ? $data['subject'] : null,
            is_string($data['title'] ?? null) ? $data['title'] : null,
            is_string($data['message'] ?? null) ? $data['message'] : null,
            is_string($data['message_type'] ?? null) ? $data['message_type'] : null,
            is_string($data['created_at'] ?? null) ? $data['created_at'] : null,
            self::count($data['total_sent'] ?? null),
            self::count($data['total_delivered'] ?? null),
            self::count($data['total_failed'] ?? null),
            self::count($data['total_complained'] ?? null),
            self::count($data['total_bounced'] ?? null),
        );
    }

    private static function count(mixed $value): int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
    }
}
