<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Customers;

/**
 * A device (push token) registered for a customer.
 */
class Device
{
    public function __construct(
        public readonly ?string $deviceId,
        public readonly ?string $deviceType,
        public readonly ?string $token,
        public readonly ?string $createdAt,
    ) {}

    /**
     * A key that is missing, or that is not a string, reads as null. Bulk customer create responses name the token
     * `device_token`, so it is read when `token` is missing.
     *
     * @param  array{device_id?: mixed, device_type?: mixed, token?: mixed, device_token?: mixed, created_at?: mixed, ...}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::text($data['device_id'] ?? null),
            self::text($data['device_type'] ?? null),
            self::text($data['token'] ?? $data['device_token'] ?? null),
            self::text($data['created_at'] ?? null),
        );
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
