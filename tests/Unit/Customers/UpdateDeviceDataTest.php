<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Enums\DeviceType;

it('keeps only the current device token when nothing else changes', function (): void {
    expect((new UpdateDeviceData(currentDeviceToken: 'old-token'))->toArray())->toBe(['current_device_token' => 'old-token']);
});

it('converts an enum device type to the API shape', function (): void {
    $data = new UpdateDeviceData(currentDeviceToken: 'old-token', deviceType: DeviceType::ANDROID, deviceToken: 'new-token');

    expect($data->toArray())->toBe([
        'current_device_token' => 'old-token',
        'device_type' => 'android',
        'device_token' => 'new-token',
    ]);
});

it('passes a string device type through', function (): void {
    $data = new UpdateDeviceData(currentDeviceToken: 'old-token', deviceType: 'ios');

    expect($data->toArray())->toBe(['current_device_token' => 'old-token', 'device_type' => 'ios']);
});
