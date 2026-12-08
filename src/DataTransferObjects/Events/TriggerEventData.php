<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Events;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use stdClass;

class TriggerEventData
{
    /**
     * @param  array<string, mixed>  $parameters  the values of the event parameters, sent next to the email and the customer
     */
    public function __construct(
        public readonly string $eventId,
        public readonly ?string $email = null,
        public readonly ?CustomerData $customer = null,
        public readonly array $parameters = [],
    ) {}

    /**
     * The email and the customer win over a parameter with the same name. An empty payload is sent as `{}`.
     *
     * @return array{event_id: string, payload: array<string, mixed>|stdClass}
     */
    public function toArray(): array
    {
        $payload = array_merge($this->parameters, array_filter([
            'email' => $this->email,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null));

        return [
            'event_id' => $this->eventId,
            'payload' => $payload === [] ? new stdClass : $payload,
        ];
    }
}
