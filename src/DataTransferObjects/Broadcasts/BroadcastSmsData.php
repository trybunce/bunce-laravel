<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

class BroadcastSmsData
{
    /**
     * @param  bool  $trackLinks  rewrite the links in the message so clicks can be tracked
     * @param  bool  $includeUnsubscribeLink  append an unsubscribe link to the message
     */
    public function __construct(
        public readonly BroadcastData $broadcast,
        public readonly bool $trackLinks,
        public readonly bool $includeUnsubscribeLink,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->broadcast->toArray() + [
            'track_links' => $this->trackLinks,
            'include_unsubscribe_link' => $this->includeUnsubscribeLink,
        ];
    }
}
