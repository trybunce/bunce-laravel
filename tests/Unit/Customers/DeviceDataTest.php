<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;

it('converts an enum device type to the API shape', function (): void {
    $device = new DeviceData(DeviceType::IOS, 'token-1');

    expect($device->toArray())->toBe(['device_type' => 'ios', 'device_token' => 'token-1']);
});

it('passes a string device type through', function (): void {
    $device = new DeviceData(deviceType: 'android', deviceToken: 'token-2');

    expect($device->deviceType)->toBe('android')
        ->and($device->deviceToken)->toBe('token-2')
        ->and($device->toArray())->toBe(['device_type' => 'android', 'device_token' => 'token-2']);
});
