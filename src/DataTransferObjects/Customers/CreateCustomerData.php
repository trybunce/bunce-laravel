<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Customers;

/**
 * The body of a customer create. The API requires the first name, last name and phone number, and at least one of the
 * customer ID or the email.
 */
class CreateCustomerData
{
    /**
     * @param  list<DeviceData>|null  $devices
     */
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $phoneNo,
        public readonly ?string $customerId = null,
        public readonly ?string $email = null,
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
