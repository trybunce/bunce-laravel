<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Customers;

use Bunce\Laravel\Enums\DeviceType;

/**
 * The body of a device update. The current device token says which device to change.
 */
class UpdateDeviceData
{
    public function __construct(
        public readonly string $currentDeviceToken,
        public readonly DeviceType|string|null $deviceType = null,
        public readonly ?string $deviceToken = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array{current_device_token: string, device_type?: string, device_token?: string}
     */
    public function toArray(): array
    {
        $data = ['current_device_token' => $this->currentDeviceToken];

        if ($this->deviceType !== null) {
            $data['device_type'] = $this->deviceType instanceof DeviceType ? $this->deviceType->value : $this->deviceType;
        }

        if ($this->deviceToken !== null) {
            $data['device_token'] = $this->deviceToken;
        }

        return $data;
    }
}
