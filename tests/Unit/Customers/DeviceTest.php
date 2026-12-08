<?php

declare(strict_types=1);

use Bunce\Laravel\Resources\Customers\Device;

it('builds a device from the API payload', function (): void {
    $device = Device::fromArray([
        'device_id' => '9c090883-8a05-40c7-9e9a-e3972f6a32d8',
        'device_type' => 'ios',
        'token' => 'token-1',
        'created_at' => '2023-12-17T08:45:52Z',
    ]);

    expect($device->deviceId)->toBe('9c090883-8a05-40c7-9e9a-e3972f6a32d8')
        ->and($device->deviceType)->toBe('ios')
        ->and($device->token)->toBe('token-1')
        ->and($device->createdAt)->toBe('2023-12-17T08:45:52Z');
});

it('reads a missing or non-string field as null', function (): void {
    $device = Device::fromArray(['device_id' => 12, 'token' => 'token-1']);

    expect($device->deviceId)->toBeNull()
        ->and($device->deviceType)->toBeNull()
        ->and($device->token)->toBe('token-1')
        ->and($device->createdAt)->toBeNull();
});

it('reads device_token when token is missing', function (): void {
    expect(Device::fromArray(['device_type' => 'android', 'device_token' => 'token-2'])->token)->toBe('token-2')
        ->and(Device::fromArray(['token' => 'token-1', 'device_token' => 'token-2'])->token)->toBe('token-1');
});
