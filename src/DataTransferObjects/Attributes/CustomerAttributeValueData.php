<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Attributes;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use InvalidArgumentException;

/**
 * The value of one attribute for one customer.
 *
 * Identify the customer in exactly one way: by customer id, by email or by a customer object.
 */
class CustomerAttributeValueData
{
    /**
     * @param  string  $id  the ID of the attribute
     * @param  string  $value  a timestamp must be written as YYYY-MM-DDTHH:MM:SSZ in UTC
     *
     * @throws InvalidArgumentException unless exactly one of $customerId, $customerEmail and $customer is given
     */
    public function __construct(
        public readonly string $id,
        public readonly string $value,
        public readonly ?string $customerId = null,
        public readonly ?string $customerEmail = null,
        public readonly ?CustomerData $customer = null,
    ) {
        $identifiers = array_filter(
            [$customerId, $customerEmail, $customer],
            fn (string|CustomerData|null $identifier): bool => $identifier !== null,
        );

        if (count($identifiers) !== 1) {
            throw new InvalidArgumentException('Give exactly one of customerId, customerEmail or customer.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'value' => $this->value,
            'customer_id' => $this->customerId,
            'customer_email' => $this->customerEmail,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
