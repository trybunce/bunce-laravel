<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Broadcasts;

/**
 * A link found in a broadcast message, with its click count.
 *
 * @phpstan-type BroadcastLinkArray array{url?: mixed, clicks?: mixed}
 */
class BroadcastLink
{
    public function __construct(
        public readonly string $url,
        public readonly int $clicks,
    ) {}

    /**
     * @param  BroadcastLinkArray  $data
     */
    public static function fromArray(array $data): self
    {
        $url = $data['url'] ?? null;
        $clicks = $data['clicks'] ?? null;

        return new self(is_string($url) ? $url : '', is_int($clicks) ? $clicks : 0);
    }
}
