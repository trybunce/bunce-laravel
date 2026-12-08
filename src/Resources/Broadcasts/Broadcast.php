<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Broadcasts;

use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * A broadcast with its delivery totals.
 *
 * @phpstan-type BroadcastArray array{id?: mixed, channel?: mixed, subject?: mixed, title?: mixed, message?: mixed, message_type?: mixed, created_at?: mixed, total_sent?: mixed, total_delivered?: mixed, total_failed?: mixed, total_complained?: mixed, total_bounced?: mixed, links?: mixed, meta?: mixed}
 */
class Broadcast
{
    /**
     * @param  BroadcastChannel|string  $channel  a channel this SDK does not know stays a string
     * @param  list<BroadcastLink>  $links  only the single-broadcast endpoint returns links; the list leaves this empty
     * @param  bool|null  $trackLinks  only sms broadcasts return their message settings
     */
    public function __construct(
        public readonly string $id,
        public readonly BroadcastChannel|string $channel,
        public readonly ?string $subject,
        public readonly ?string $title,
        public readonly ?string $message,
        public readonly ?string $messageType,
        public readonly ?string $createdAt,
        public readonly int $totalSent,
        public readonly int $totalDelivered,
        public readonly int $totalFailed,
        public readonly ?int $totalComplained,
        public readonly int $totalBounced,
        public readonly array $links,
        public readonly ?bool $trackLinks,
        public readonly ?bool $includeUnsubscribeLink,
    ) {}

    /**
     * Missing totals read as zero.
     *
     * @param  BroadcastArray  $data
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;
        $channel = $data['channel'] ?? null;
        $subject = $data['subject'] ?? null;
        $title = $data['title'] ?? null;
        $message = $data['message'] ?? null;
        $messageType = $data['message_type'] ?? null;
        $createdAt = $data['created_at'] ?? null;
        $totalSent = $data['total_sent'] ?? null;
        $totalDelivered = $data['total_delivered'] ?? null;
        $totalFailed = $data['total_failed'] ?? null;
        $totalComplained = $data['total_complained'] ?? null;
        $totalBounced = $data['total_bounced'] ?? null;
        $meta = $data['meta'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API broadcast has no id.');
        }

        $trackLinks = is_array($meta) ? ($meta['track_links'] ?? null) : null;
        $includeUnsubscribeLink = is_array($meta) ? ($meta['include_unsubscribe_link'] ?? null) : null;

        return new self(
            $id,
            is_string($channel) ? (BroadcastChannel::tryFrom($channel) ?? $channel) : '',
            is_string($subject) ? $subject : null,
            is_string($title) ? $title : null,
            is_string($message) ? $message : null,
            is_string($messageType) ? $messageType : null,
            is_string($createdAt) ? $createdAt : null,
            is_int($totalSent) ? $totalSent : 0,
            is_int($totalDelivered) ? $totalDelivered : 0,
            is_int($totalFailed) ? $totalFailed : 0,
            is_int($totalComplained) ? $totalComplained : null,
            is_int($totalBounced) ? $totalBounced : 0,
            self::links($data['links'] ?? null),
            is_bool($trackLinks) ? $trackLinks : null,
            is_bool($includeUnsubscribeLink) ? $includeUnsubscribeLink : null,
        );
    }

    /**
     * @return list<BroadcastLink>
     */
    private static function links(mixed $links): array
    {
        if (! is_array($links)) {
            return [];
        }

        $mapped = [];

        foreach ($links as $link) {
            if (is_array($link)) {
                $mapped[] = BroadcastLink::fromArray($link);
            }
        }

        return $mapped;
    }
}
