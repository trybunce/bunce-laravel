<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Customers;

/**
 * One customer in a bulk update. The customer ID says which customer to change, and the other fields are optional.
 */
class BulkUpdateCustomerData
{
    /**
     * @param  list<DeviceData>|null  $devices
     */
    public function __construct(
        public readonly string $customerId,
        public readonly ?string $email = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $phoneNo = null,
        public readonly ?array $devices = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'customer_id' => $this->customerId,
            'email' => $this->email,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'phone_no' => $this->phoneNo,
            'devices' => $this->devices === null
                ? null
                : array_map(fn (DeviceData $device): array => $device->toArray(), $this->devices),
        ], fn (mixed $value): bool => $value !== null);
    }
}
