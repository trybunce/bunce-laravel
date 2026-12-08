<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

/**
 * A push notification broadcast has no fields beyond the shared ones.
 */
class BroadcastPushNotificationData
{
    public function __construct(public readonly BroadcastData $broadcast) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->broadcast->toArray();
    }
}
