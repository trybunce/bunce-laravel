<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Customers;

/**
 * A customer. The date fields are the strings the API returns.
 */
class Customer
{
    /**
     * @param  list<Device>  $devices
     */
    public function __construct(
        public readonly ?string $customerId,
        public readonly ?string $email,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $phoneNo,
        public readonly ?string $providers,
        public readonly ?string $customerCreatedAt,
        public readonly ?string $updatedAt,
        public readonly ?string $lastInteraction,
        public readonly array $devices = [],
    ) {}

    /**
     * A key that is missing, or that is not a string, reads as null. Missing devices read as an empty list.
     *
     * @param  array{customer_id?: mixed, email?: mixed, first_name?: mixed, last_name?: mixed, phone_no?: mixed, providers?: mixed, customer_created_at?: mixed, updated_at?: mixed, last_interaction?: mixed, devices?: mixed, ...}  $data
     */
    public static function fromArray(array $data): self
    {
        $devices = [];

        if (is_array($data['devices'] ?? null)) {
            foreach ($data['devices'] as $device) {
                if (is_array($device)) {
                    $devices[] = Device::fromArray($device);
                }
            }
        }

        return new self(
            self::text($data['customer_id'] ?? null),
            self::text($data['email'] ?? null),
            self::text($data['first_name'] ?? null),
            self::text($data['last_name'] ?? null),
            self::text($data['phone_no'] ?? null),
            self::text($data['providers'] ?? null),
            self::text($data['customer_created_at'] ?? null),
            self::text($data['updated_at'] ?? null),
            self::text($data['last_interaction'] ?? null),
            $devices,
        );
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
