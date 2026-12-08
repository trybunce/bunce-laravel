<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Broadcasts;

use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * One delivery or engagement event of a message sent to a recipient.
 *
 * @phpstan-type BroadcastLogArray array{id?: mixed, status?: mixed, action_at?: mixed, response?: mixed, broadcast?: mixed, customer?: mixed}
 */
class BroadcastLog
{
    /**
     * @param  BroadcastLogStatus|string  $status  a status this SDK does not know stays a string
     * @param  string|null  $response  extra detail of the event; the clicked URL for a clicked log
     * @param  BroadcastLogBroadcast|null  $broadcast  null when the broadcast can no longer be resolved
     * @param  BroadcastLogCustomer|null  $customer  null when the customer can no longer be resolved
     */
    public function __construct(
        public readonly string $id,
        public readonly BroadcastLogStatus|string $status,
        public readonly ?string $actionAt,
        public readonly ?string $response,
        public readonly ?BroadcastLogBroadcast $broadcast,
        public readonly ?BroadcastLogCustomer $customer,
    ) {}

    /**
     * @param  BroadcastLogArray  $data
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;
        $status = $data['status'] ?? null;
        $actionAt = $data['action_at'] ?? null;
        $response = $data['response'] ?? null;
        $broadcast = $data['broadcast'] ?? null;
        $customer = $data['customer'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API broadcast log has no id.');
        }

        return new self(
            $id,
            is_string($status) ? (BroadcastLogStatus::tryFrom($status) ?? $status) : '',
            is_string($actionAt) ? $actionAt : null,
            is_string($response) ? $response : null,
            is_array($broadcast) ? BroadcastLogBroadcast::fromArray($broadcast) : null,
            is_array($customer) ? BroadcastLogCustomer::fromArray($customer) : null,
        );
    }
}
