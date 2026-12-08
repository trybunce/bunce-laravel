<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Broadcasts;

/**
 * The recipient of a broadcast log entry.
 *
 * @phpstan-type BroadcastLogCustomerArray array{customer_id?: mixed, email?: mixed, phone_no?: mixed, first_name?: mixed, last_name?: mixed}
 */
class BroadcastLogCustomer
{
    public function __construct(
        public readonly string $customerId,
        public readonly ?string $email,
        public readonly ?string $phoneNo,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
    ) {}

    /**
     * @param  BroadcastLogCustomerArray  $data
     */
    public static function fromArray(array $data): self
    {
        $customerId = $data['customer_id'] ?? null;
        $email = $data['email'] ?? null;
        $phoneNo = $data['phone_no'] ?? null;
        $firstName = $data['first_name'] ?? null;
        $lastName = $data['last_name'] ?? null;

        return new self(
            is_string($customerId) ? $customerId : '',
            is_string($email) ? $email : null,
            is_string($phoneNo) ? $phoneNo : null,
            is_string($firstName) ? $firstName : null,
            is_string($lastName) ? $lastName : null,
        );
    }
}
