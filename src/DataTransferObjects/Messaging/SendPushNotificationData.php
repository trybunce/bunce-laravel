<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Messaging;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Enums\PushProvider;

class SendPushNotificationData
{
    /**
     * Give $email or $customerId (or $customer) to identify the recipient. $deviceToken and $deviceType are required
     * when the customer does not exist yet or has no device.
     */
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly PushProvider|string $provider = PushProvider::FIREBASE,
        public readonly ?string $email = null,
        public readonly ?string $customerId = null,
        public readonly ?string $messageType = null,
        public readonly ?string $deviceToken = null,
        public readonly DeviceType|string|null $deviceType = null,
        public readonly ?CustomerData $customer = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'email' => $this->email,
            'customer_id' => $this->customerId,
            'message' => $this->message,
            'provider' => $this->provider instanceof PushProvider ? $this->provider->value : $this->provider,
            'message_type' => $this->messageType,
            'device_token' => $this->deviceToken,
            'device_type' => $this->deviceType instanceof DeviceType ? $this->deviceType->value : $this->deviceType,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
