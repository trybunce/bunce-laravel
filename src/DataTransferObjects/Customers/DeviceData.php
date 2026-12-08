<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Customers;

use Bunce\Laravel\Enums\DeviceType;

class DeviceData
{
    public function __construct(
        public readonly DeviceType|string $deviceType,
        public readonly string $deviceToken,
    ) {}

    /**
     * @return array{device_type: string, device_token: string}
     */
    public function toArray(): array
    {
        return [
            'device_type' => $this->deviceType instanceof DeviceType ? $this->deviceType->value : $this->deviceType,
            'device_token' => $this->deviceToken,
        ];
    }
}
