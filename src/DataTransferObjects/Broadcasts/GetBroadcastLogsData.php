<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Enums\BroadcastLogStatus;

/**
 * The filters of the broadcast logs. They combine with AND, and the API keeps logs for the last 3 months.
 */
class GetBroadcastLogsData
{
    /**
     * @param  list<BroadcastLogStatus|string>|null  $statuses  event types to keep
     * @param  list<string>|null  $customerIds  keep the logs of these recipients
     * @param  string|null  $from  inclusive lower bound of the event date
     * @param  string|null  $to  inclusive upper bound of the event date, on or after $from
     * @param  int|null  $perPage  1 to 100
     */
    public function __construct(
        public readonly ?array $statuses = null,
        public readonly BroadcastChannel|string|null $channel = null,
        public readonly ?string $broadcastId = null,
        public readonly ?array $customerIds = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?int $perPage = null,
        public readonly ?string $cursor = null,
    ) {}

    /**
     * The query parameters; the filters that are null are left out.
     *
     * @return array<string, int|string|list<string>>
     */
    public function toArray(): array
    {
        return array_filter([
            'statuses' => $this->statuses === null
                ? null
                : array_map(fn (BroadcastLogStatus|string $status): string => $status instanceof BroadcastLogStatus ? $status->value : $status, $this->statuses),
            'channel' => $this->channel instanceof BroadcastChannel ? $this->channel->value : $this->channel,
            'broadcast_id' => $this->broadcastId,
            'customer_ids' => $this->customerIds,
            'from' => $this->from,
            'to' => $this->to,
            'per_page' => $this->perPage,
            'cursor' => $this->cursor,
        ], fn (mixed $value): bool => $value !== null);
    }
}
