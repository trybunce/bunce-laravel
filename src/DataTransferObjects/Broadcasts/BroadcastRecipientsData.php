<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\RecipientType;

class BroadcastRecipientsData
{
    /**
     * @param  list<CustomerData>|null  $customers  required by the API when the type is customer
     * @param  list<string>|null  $segments  segment IDs, required by the API when the type is segment
     */
    public function __construct(
        public readonly RecipientType $type,
        public readonly ?array $customers = null,
        public readonly ?array $segments = null,
    ) {}

    /**
     * The lists that are null are left out.
     *
     * @return array{type: string, customers?: list<array<string, mixed>>, segments?: list<string>}
     */
    public function toArray(): array
    {
        $recipients = ['type' => $this->type->value];

        if ($this->customers !== null) {
            $recipients['customers'] = array_map(
                fn (CustomerData $customer): array => $customer->toArray(),
                $this->customers,
            );
        }

        if ($this->segments !== null) {
            $recipients['segments'] = $this->segments;
        }

        return $recipients;
    }
}
